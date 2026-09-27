<?php

namespace App\Services;

use App\Models\GameRun;
use App\Models\Item;
use App\Models\Recipe;
use App\Models\SurvivalRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class GameService
{
    private const BONUS_INTERVAL = 30;

    private const INITIAL_BAG_CAPACITY = 3;

    private const INITIAL_STATUS_MAX = 100;

    private const BONUS_MAX_INCREASE = 10;

    private const BONUS_RECOVERY = 15;

    private const LUCK_BONUS_STEP = 0.15;

    private const MAX_LOGS = 40;

    private const ACTIONS = ['eat', 'get', 'rest'];

    private const BONUSES = ['hunger', 'health', 'bag', 'dangerLuck', 'goodLuck', 'reroll'];

    public function __construct(private readonly GameRandomizer $randomizer)
    {
    }

    public function startOrResume(User $user): GameRun
    {
        return DB::transaction(function () use ($user): GameRun {
            $this->lockUser($user);
            $run = $this->findRun($user);

            if ($run !== null) {
                return $run->load('currentItem');
            }

            return $this->createRun($user);
        });
    }

    public function pendingBonusDay(GameRun $run): ?int
    {
        $nextDay = $run->day + 1;

        return $nextDay % self::BONUS_INTERVAL === 0 && ! in_array($nextDay, $run->bonus_days ?? [], true)
            ? $nextDay
            : null;
    }

    public function nextBonusDay(GameRun $run): int
    {
        $nextBonusDay = (int) (floor($run->day / self::BONUS_INTERVAL) + 1) * self::BONUS_INTERVAL;
        $bonusDays = $run->bonus_days ?? [];

        while (in_array($nextBonusDay, $bonusDays, true)) {
            $nextBonusDay += self::BONUS_INTERVAL;
        }

        return $nextBonusDay;
    }

    public function advance(User $user, string $action, int $expectedTurn): array
    {
        if (! in_array($action, self::ACTIONS, true)) {
            throw new InvalidArgumentException('Unknown game action.');
        }

        return DB::transaction(function () use ($user, $action, $expectedTurn): array {
            $run = $this->lockRun($user, $expectedTurn);

            if ($run->game_over) {
                return $this->result($run, 'このランはすでに終了しています。', 'warning');
            }

            if ($this->pendingBonusDay($run) !== null) {
                return $this->result($run, '先に日数ボーナスを選択してください。', 'warning');
            }

            $item = Item::query()->findOrFail($run->current_item_id);
            $bag = $this->bag($run);
            $buffAtStart = $run->medicine_turns;
            $activatedMedicine = false;
            $dailyCost = 0;

            if ($action === 'eat') {
                $run->passes = 0;
                $outcome = $this->consumeItem($run, $item);
                $activatedMedicine = $outcome['activatedMedicine'];
                $this->addLog($run, $item->name.'を食べた。', 'good');
                foreach ($outcome['lines'] as $line) {
                    $this->addLog($run, $line, $outcome['diedImmediately'] ? 'danger' : 'neutral');
                }
                $dailyCost = $this->dailyCost('eat', false, (int) $run->passes);

                if ($outcome['diedImmediately']) {
                    $run->hunger = $this->clamp($run->hunger - $dailyCost, 0, $run->max_hunger);
                    $run->day++;
                    $this->endRun($run, '毒死', '口にしたものの毒が、胃薬のない体を止めた。');

                    return $this->result($run, '毒が体を止めました。', 'danger');
                }
            }

            if ($action === 'get') {
                $bagWasFull = count($bag) >= $run->max_bag;

                if ($bagWasFull) {
                    $run->passes = min(99, $run->passes + 1);
                    $this->addLog($run, $item->name.'を取得できず、破棄した。', 'danger');
                    $this->addLog($run, '連続スルーが'.$run->passes.'回。次の空腹消費が重くなる。');
                } else {
                    $bag[] = $item->id;
                    $run->passes = 0;
                    $this->addLog($run, $item->name.'をカバンに入れた。', 'good');
                }

                $dailyCost = $this->dailyCost('get', $bagWasFull, (int) $run->passes);
            }

            if ($action === 'rest') {
                $run->passes = 0;
                $run->health = $this->clamp($run->health + 25, 0, $run->max_health);
                $this->addLog($run, '眠って体調が25%回復した。', 'good');
                $dailyCost = $this->dailyCost('rest', false, (int) $run->passes);
            }

            $run->bag_item_ids = $bag;
            $run->hunger = $this->clamp($run->hunger - $dailyCost, 0, $run->max_hunger);
            $this->addLog($run, '一日の空腹消費：'.$dailyCost.'%。');
            $run->day++;
            $this->tickMedicine($run, $buffAtStart, $activatedMedicine);
            $this->applyNaturalHealing($run);

            if ($this->dead($run)) {
                $reason = $run->hunger <= 0 ? '餓死' : '衰弱死';
                $description = $run->hunger <= 0
                    ? '空腹度が0%になった。生きるための燃料が尽きた。'
                    : '体調が0%になった。体が先に限界を迎えた。';
                $this->endRun($run, $reason, $description);

                return $this->result($run, $description, 'danger');
            }

            $run->current_item_id = $this->drawFieldItem($run)->id;
            $nextItem = Item::query()->findOrFail($run->current_item_id);
            $this->addLog($run, 'DAY '.str_pad((string) ($run->day + 1), 3, '0', STR_PAD_LEFT).'：'.$nextItem->name.'が目の前に現れた。');
            $this->advanceTurn($run);

            return $this->result($run, '次の日へ進みました。', 'success');
        });
    }

    public function confirmBonus(User $user, string $bonus, int $expectedTurn): array
    {
        if (! in_array($bonus, self::BONUSES, true)) {
            throw new InvalidArgumentException('Unknown bonus.');
        }

        return DB::transaction(function () use ($user, $bonus, $expectedTurn): array {
            $run = $this->lockRun($user, $expectedTurn);
            $bonusDay = $this->pendingBonusDay($run);

            if ($run->game_over) {
                return $this->result($run, 'このランはすでに終了しています。', 'warning');
            }

            if ($bonusDay === null) {
                return $this->result($run, '現在、選択できるボーナスはありません。', 'warning');
            }

            $message = $this->applyBonus($run, $bonus);
            $bonusDays = $run->bonus_days ?? [];
            $bonusDays[] = $bonusDay;
            $run->bonus_days = $bonusDays;
            $this->addLog($run, 'DAY '.str_pad((string) $bonusDay, 3, '0', STR_PAD_LEFT).'ボーナス：'.$message, 'good');
            $this->advanceTurn($run);

            return $this->result($run, $message, 'success');
        });
    }

    public function reroll(User $user, int $expectedTurn): array
    {
        return DB::transaction(function () use ($user, $expectedTurn): array {
            $run = $this->lockRun($user, $expectedTurn);

            if ($run->game_over || $run->reroll_tickets < 1) {
                return $this->result($run, '引き直し券がありません。', 'warning');
            }

            if ($this->pendingBonusDay($run) !== null) {
                return $this->result($run, '先に日数ボーナスを選択してください。', 'warning');
            }

            $previous = Item::query()->findOrFail($run->current_item_id);
            $next = $this->drawFieldItem($run, $previous->id);
            $run->current_item_id = $next->id;
            $run->reroll_tickets--;
            $this->addLog($run, '引き直し券を使った。'.$previous->name.' → '.$next->name.'。', 'good');
            $this->advanceTurn($run);

            return $this->result($run, '引き直しました。', 'success');
        });
    }

    public function useBagItem(User $user, int $slot, int $expectedTurn): array
    {
        return DB::transaction(function () use ($user, $slot, $expectedTurn): array {
            $run = $this->lockRun($user, $expectedTurn);
            $bag = $this->bag($run);

            if ($run->game_over || ! array_key_exists($slot, $bag)) {
                return $this->result($run, 'そのアイテムは使用できません。', 'warning');
            }

            if ($this->pendingBonusDay($run) !== null) {
                return $this->result($run, '先に日数ボーナスを選択してください。', 'warning');
            }

            $item = Item::query()->find($bag[$slot]);
            if ($item === null) {
                array_splice($bag, $slot, 1);
                $run->bag_item_ids = $bag;
                $this->advanceTurn($run);

                return $this->result($run, '存在しないアイテムをカバンから除去しました。', 'warning');
            }

            array_splice($bag, $slot, 1);
            $run->bag_item_ids = $bag;
            $outcome = $this->consumeItem($run, $item);
            $this->addLog($run, $item->name.'をカバンから使用した。', 'good');
            foreach ($outcome['lines'] as $line) {
                $this->addLog($run, $line, $outcome['diedImmediately'] ? 'danger' : 'neutral');
            }

            if ($outcome['diedImmediately']) {
                $this->endRun($run, '毒死', 'カバンから取り出したものにも、危険は残っていた。');

                return $this->result($run, 'カバンのアイテムが毒を持っていました。', 'danger');
            }

            if ($this->dead($run)) {
                $reason = $run->hunger <= 0 ? '餓死' : '衰弱死';
                $description = $run->hunger <= 0
                    ? '空腹度が0%になった。生きるための燃料が尽きた。'
                    : '体調が0%になった。体が先に限界を迎えた。';
                $this->endRun($run, $reason, $description);

                return $this->result($run, $description, 'danger');
            }

            $this->advanceTurn($run);

            return $this->result($run, $item->name.'を使用しました。日数は進みません。', 'success');
        });
    }

    public function combine(User $user, array $slots, int $expectedTurn): array
    {
        return DB::transaction(function () use ($user, $slots, $expectedTurn): array {
            $run = $this->lockRun($user, $expectedTurn);
            $bag = $this->bag($run);
            $slots = array_values(array_map('intval', $slots));

            if ($run->game_over
                || count($slots) < 2
                || count($slots) > 3
                || count($slots) !== count(array_unique($slots))
                || count($slots) !== count(array_filter($slots, fn (int $slot) => array_key_exists($slot, $bag)))) {
                return $this->result($run, '2つまたは3つのアイテムを選択してください。', 'warning');
            }

            if ($this->pendingBonusDay($run) !== null) {
                return $this->result($run, '先に日数ボーナスを選択してください。', 'warning');
            }

            sort($slots);
            $selectedIds = array_map(fn (int $slot): int => (int) $bag[$slot], $slots);
            $selectedItems = Item::query()->whereIn('id', $selectedIds)->get()->keyBy('id');

            if ($selectedItems->count() !== count(array_unique($selectedIds))) {
                return $this->result($run, '調合対象のアイテムが見つかりません。', 'warning');
            }

            $sourceKeys = [];

            foreach ($selectedIds as $selectedId) {
                $sourceKeys[] = $selectedItems->get($selectedId)->source_key;
            }

            sort($sourceKeys);
            $recipe = Recipe::query()
                ->with('outputItem')
                ->where('source_key', implode('|', $sourceKeys))
                ->first();

            if ($recipe === null) {
                return $this->result($run, '調合失敗：レシピ不一致です。アイテムは残ります。', 'warning');
            }

            foreach (array_reverse($slots) as $slot) {
                array_splice($bag, $slot, 1);
            }
            $bag[] = $recipe->outputItem->id;
            $run->bag_item_ids = $bag;
            $run->save();
            $user->craftedItems()->syncWithoutDetaching([$recipe->outputItem->id]);
            $this->addLog($run, implode(' + ', array_map(fn (int $id): string => $selectedItems->get($id)->name, $selectedIds)).' → '.$recipe->outputItem->name.'。', 'good');
            $this->advanceTurn($run);

            return $this->result($run, '調合成功：'.$recipe->outputItem->name, 'success');
        });
    }

    public function reset(User $user, int $expectedTurn): GameRun
    {
        return DB::transaction(function () use ($user, $expectedTurn): GameRun {
            $run = $this->lockRun($user, $expectedTurn);

            if (! $run->game_over) {
                throw new LogicException('Only a finished game run can be reset.');
            }

            $run->delete();

            return $this->createRun($user);
        });
    }

    private function createRun(User $user): GameRun
    {
        $item = $this->drawFieldItem();

        $run = GameRun::query()->create([
            'user_id' => $user->id,
            'current_item_id' => $item->id,
            'day' => 0,
            'hunger' => 25,
            'health' => 50,
            'max_hunger' => self::INITIAL_STATUS_MAX,
            'max_health' => self::INITIAL_STATUS_MAX,
            'max_bag' => self::INITIAL_BAG_CAPACITY,
            'bag_item_ids' => [],
            'passes' => 0,
            'medicine_turns' => 0,
            'bonus_days' => [],
            'danger_luck' => 0,
            'good_luck' => 0,
            'reroll_tickets' => 0,
            'logs' => [
                ['text' => '生存開始。空腹度25%、体調50%。', 'tone' => 'good'],
                ['text' => '目の前に'.$item->name.'が現れた。', 'tone' => 'neutral'],
            ],
            'game_over' => false,
            'turn' => 1,
        ]);

        return $run->load('currentItem');
    }

    private function lockUser(User $user): void
    {
        User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
    }

    private function lockRun(User $user, int $expectedTurn): GameRun
    {
        $run = GameRun::query()->where('user_id', $user->id)->lockForUpdate()->first();

        if ($run === null) {
            throw new LogicException('A game run has not been initialized.');
        }

        if ((int) $run->turn !== $expectedTurn) {
            throw new GameTurnMismatch('The game screen is out of date.');
        }

        return $run;
    }

    private function findRun(User $user): ?GameRun
    {
        return GameRun::query()->where('user_id', $user->id)->first();
    }

    private function result(GameRun $run, string $message, string $tone): array
    {
        $run->save();

        return [
            'run' => $run->load('currentItem'),
            'message' => $message,
            'tone' => $tone,
        ];
    }

    private function advanceTurn(GameRun $run): void
    {
        $run->turn++;
        $run->save();
    }

    private function endRun(GameRun $run, string $reason, string $description): void
    {
        $run->game_over = true;
        $run->end_reason = $reason;
        $run->end_description = $description;
        $run->turn++;
        $run->save();

        SurvivalRecord::query()->firstOrCreate(
            ['game_run_id' => $run->id],
            [
                'user_id' => $run->user_id,
                'survival_days' => $run->day,
                'end_reason' => $reason,
            ],
        );
    }

    private function bag(GameRun $run): array
    {
        return array_values(array_map('intval', $run->bag_item_ids ?? []));
    }

    private function consumeItem(GameRun $run, Item $item): array
    {
        $protectedByMedicine = $run->medicine_turns > 0;
        $conditionChange = (int) $item->condition_change;
        $effectiveChange = $protectedByMedicine && $conditionChange > 0 ? 0 : $conditionChange;
        $lines = [];
        $activatedMedicine = false;

        if ((int) $item->hunger_recovery > 0) {
            $run->hunger = $this->clamp($run->hunger + $item->hunger_recovery, 0, $run->max_hunger);
            $lines[] = '空腹度が'.$item->hunger_recovery.'%回復した。';
        }

        if ($effectiveChange !== 0) {
            $run->health = $this->clamp($run->health - $effectiveChange, 0, $run->max_health);
        }

        if ($conditionChange < 0) {
            $lines[] = '体調が'.abs($conditionChange).'%回復した。';
        } elseif ($conditionChange > 0 && $protectedByMedicine) {
            $lines[] = '胃薬バフが体調ダメージを無効化した。';
        } elseif ($conditionChange > 0) {
            $lines[] = '体調が'.$conditionChange.'%減った。';
        }

        if ($this->specialEffect($item) === 'medicine') {
            $run->medicine_turns = 3;
            $activatedMedicine = true;
            $lines[] = '胃薬バフが発動。これから3日間、毒の影響を防ぐ。';
        }

        $diedImmediately = false;
        $deathRate = (float) $item->instant_death_rate;

        if ($deathRate > 0 && ! $protectedByMedicine && $this->randomPercent() < $deathRate) {
            $diedImmediately = true;
            $lines[] = '致死判定を引いた。毒が体を止めた。';
        } elseif ($deathRate > 0 && $protectedByMedicine) {
            $lines[] = '胃薬バフが即死判定を無効化した。';
        }

        if ($lines === []) {
            $lines[] = '目立った変化はなかった。';
        }

        return [
            'lines' => $lines,
            'diedImmediately' => $diedImmediately,
            'activatedMedicine' => $activatedMedicine,
        ];
    }

    private function applyBonus(GameRun $run, string $bonus): string
    {
        if ($bonus === 'hunger') {
            $run->max_hunger += self::BONUS_MAX_INCREASE;
            $run->hunger = $this->clamp($run->hunger + self::BONUS_RECOVERY, 0, $run->max_hunger);

            return '空腹上限が'.$run->max_hunger.'%になり、空腹度が'.self::BONUS_RECOVERY.'%回復した。';
        }

        if ($bonus === 'health') {
            $run->max_health += self::BONUS_MAX_INCREASE;
            $run->health = $this->clamp($run->health + self::BONUS_RECOVERY, 0, $run->max_health);

            return '体調上限が'.$run->max_health.'%になり、体調が'.self::BONUS_RECOVERY.'%回復した。';
        }

        if ($bonus === 'bag') {
            $run->max_bag++;

            return 'バッグ容量が'.$run->max_bag.'枠になった。';
        }

        if ($bonus === 'dangerLuck') {
            $run->danger_luck += self::LUCK_BONUS_STEP;

            return '危険なアイテムの出現率補正が'.round($run->danger_luck * 100).'%になった。';
        }

        if ($bonus === 'goodLuck') {
            $run->good_luck += self::LUCK_BONUS_STEP;

            return '良品の出現率補正が+'.round($run->good_luck * 100).'%になった。';
        }

        $run->reroll_tickets++;

        return '引き直し券を1枚獲得した。残り'.$run->reroll_tickets.'枚。';
    }

    private function tickMedicine(GameRun $run, int $buffAtStart, bool $activatedMedicine): void
    {
        if ($buffAtStart < 1 || $activatedMedicine) {
            return;
        }

        $run->medicine_turns = max(0, $run->medicine_turns - 1);
        $this->addLog(
            $run,
            $run->medicine_turns > 0
                ? '胃薬バフの残り日数：'.$run->medicine_turns.'日。'
                : '胃薬バフが切れた。',
            $run->medicine_turns > 0 ? 'good' : 'neutral',
        );
    }

    private function applyNaturalHealing(GameRun $run): void
    {
        if ($run->hunger < 70) {
            return;
        }

        $run->health = $this->clamp($run->health + 5, 0, $run->max_health);
        $this->addLog($run, '満腹域の自然治癒で、体調が5%回復した。', 'good');
    }

    private function dead(GameRun $run): bool
    {
        return $run->hunger <= 0 || $run->health <= 0;
    }

    private function dailyCost(string $action, bool $passWasFull, int $passes): int
    {
        $cost = $action === 'rest'
            ? $this->randomizer->integer(15, 25)
            : $this->randomizer->integer(5, 10);

        return $passWasFull ? $cost + min($passes * 2, 18) : $cost;
    }

    private function drawFieldItem(?GameRun $run = null, ?int $excludeId = null): Item
    {
        $items = Item::query()->where('field_spawn_weight', '>', 0)->get();

        if ($items->isEmpty()) {
            throw new LogicException('No field items are available.');
        }

        $weighted = [];
        $total = 0.0;
        $dangerLuck = $run?->danger_luck ?? 0.0;
        $goodLuck = $run?->good_luck ?? 0.0;

        foreach ($items as $item) {
            if ($excludeId !== null && $item->id === $excludeId && $items->count() > 1) {
                continue;
            }

            $factor = 1.0;
            if ($this->isDangerous($item)) {
                $factor = max(0.1, 1 - $dangerLuck);
            } elseif ($this->isGood($item)) {
                $factor = 1 + $goodLuck;
            }

            $weight = $item->field_spawn_weight * $factor;
            $weighted[] = ['item' => $item, 'weight' => $weight];
            $total += $weight;
        }

        if ($total <= 0) {
            throw new LogicException('No weighted field items are available.');
        }

        $roll = ($this->randomizer->integer(1, 1_000_000) / 1_000_000) * $total;
        foreach ($weighted as $entry) {
            $roll -= $entry['weight'];
            if ($roll <= 0) {
                return $entry['item'];
            }
        }

        return $weighted[array_key_last($weighted)]['item'];
    }

    private function isDangerous(Item $item): bool
    {
        return $item->category === 'DANGER'
            || (float) $item->instant_death_rate > 0
            || (int) $item->condition_change > 0;
    }

    private function isGood(Item $item): bool
    {
        return ! $this->isDangerous($item) && (
            in_array($item->category, ['FOOD', 'WATER', 'MEDICINE'], true)
            || (int) $item->hunger_recovery > 0
            || (int) $item->condition_change < 0
        );
    }

    private function specialEffect(Item $item): ?string
    {
        return $item->special_effect['key'] ?? null;
    }

    private function randomPercent(): float
    {
        return $this->randomizer->percentage();
    }

    private function clamp(int|float $value, int|float $minimum, int|float $maximum): int|float
    {
        return min($maximum, max($minimum, $value));
    }

    private function addLog(GameRun $run, string $text, string $tone = 'neutral'): void
    {
        $logs = $run->logs ?? [];
        array_unshift($logs, ['text' => $text, 'tone' => $tone]);
        $run->logs = array_slice($logs, 0, self::MAX_LOGS);
    }
}