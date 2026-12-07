<?php

namespace App\Services;

use App\Models\GameRun;
use App\Models\Item;
use App\Models\Recipe;
use App\Models\SurvivalRecord;
use Illuminate\Support\Collection;

/**
 * ゲーム画面（Game/Index）に渡す props を作る。表示用の計算はここで済ませ、画面側では分岐だけにする。
 */
class GamePageProps
{
    private const BONUS_OPTIONS = [
        ['key' => 'hunger', 'name' => '空腹の余裕', 'detail' => '空腹上限+10 / 現在値+15'],
        ['key' => 'health', 'name' => '体調の余裕', 'detail' => '体調上限+10 / 現在値+15'],
        ['key' => 'bag', 'name' => 'バッグ拡張', 'detail' => 'バッグ容量+1'],
        ['key' => 'dangerLuck', 'name' => '危険回避', 'detail' => '危険アイテムの出現率-15%'],
        ['key' => 'goodLuck', 'name' => '良品の引き寄せ', 'detail' => '安全な食料・水・薬の出現率+15%'],
        ['key' => 'reroll', 'name' => '引き直し券', 'detail' => '日数を進めずアイテムを1回変更'],
    ];

    /**
     * @param  Collection<int, Item|null>  $bagItems  カバンの各スロットのアイテム（見つからないスロットは null）
     * @param  Collection<int, Item>  $craftedItems
     * @param  Collection<int, SurvivalRecord>  $survivalRecords
     * @param  Collection<int, Recipe>  $recipes
     * @return array<string, mixed>
     */
    public function build(
        GameRun $run,
        Collection $bagItems,
        Collection $craftedItems,
        Collection $survivalRecords,
        Collection $recipes,
        ?int $pendingBonusDay,
        int $nextBonusDay,
    ): array {
        $currentItem = $run->currentItem;
        $logs = $run->logs ?? [];
        $bagCount = count($run->bag_item_ids ?? []);
        $craftedIds = $craftedItems->pluck('id');
        $recipesByCount = $recipes->groupBy(fn (Recipe $recipe) => $recipe->ingredients->sum('quantity'));

        return [
            'run' => [
                'turn' => $run->turn,
                'day' => $run->day,
                'dayLabel' => $this->pad($run->day),
                'nextDayLabel' => $this->pad($run->day + 1),
                'hunger' => $run->hunger,
                'maxHunger' => $run->max_hunger,
                'hungerPercent' => min(100, ($run->hunger / max(1, $run->max_hunger)) * 100),
                'health' => $run->health,
                'maxHealth' => $run->max_health,
                'healthPercent' => min(100, ($run->health / max(1, $run->max_health)) * 100),
                'medicineTurns' => $run->medicine_turns,
                'passes' => $run->passes,
                'rerollTickets' => $run->reroll_tickets,
                'maxBag' => $run->max_bag,
                'maxBagLabel' => $this->pad($run->max_bag, 2),
                'bagCount' => $bagCount,
                'bagFull' => $bagCount >= $run->max_bag,
                'dangerLuckPercent' => (int) round($run->danger_luck * 100),
                'goodLuckPercent' => (int) round($run->good_luck * 100),
                'gameOver' => (bool) $run->game_over,
                'endReason' => $run->end_reason,
                'endDescription' => $run->end_description,
            ],
            'currentItem' => $currentItem ? [
                'name' => $currentItem->name,
                'description' => $currentItem->description,
            ] : null,
            'pendingBonusDay' => $pendingBonusDay,
            'pendingBonusLabel' => $pendingBonusDay ? $this->pad($pendingBonusDay) : null,
            'nextBonusLabel' => $this->pad($nextBonusDay),
            'bonusOptions' => self::BONUS_OPTIONS,
            'bagItems' => $bagItems
                ->map(fn (?Item $item, int $slot) => $item ? [
                    'slot' => $slot,
                    'category' => $item->category,
                    'name' => $item->name,
                    'description' => $item->description,
                    'meta' => '空腹 +'.$item->hunger_recovery.' / 体調 '.($item->condition_change <= 0 ? '+' : '-').abs($item->condition_change).'%',
                ] : null)
                ->filter()
                ->values()
                ->all(),
            'recipeSummary' => [
                'twoIngredientCount' => $recipesByCount->get(2)?->count() ?? 0,
                'threeIngredientCount' => $recipesByCount->get(3)?->count() ?? 0,
            ],
            'recipeGroups' => $recipesByCount
                ->map(fn (Collection $group, int $ingredientCount) => [
                    'ingredientCount' => $ingredientCount,
                    'patternCount' => $group->count(),
                    'recipes' => $group->map(fn (Recipe $recipe) => [
                        'label' => $recipe->ingredients->map(fn ($ingredient) => $ingredient->item->name)->join(' + ').' → '.$recipe->outputItem->name,
                        'crafted' => $craftedIds->contains($recipe->outputItem->id),
                    ])->values()->all(),
                ])
                ->values()
                ->all(),
            'craftedItems' => $craftedItems
                ->map(fn (Item $item) => ['name' => $item->name, 'category' => $item->category])
                ->values()
                ->all(),
            'survivalRecords' => $survivalRecords
                ->map(fn (SurvivalRecord $record) => [
                    'survivalDays' => $record->survival_days,
                    'endReason' => $record->end_reason,
                ])
                ->values()
                ->all(),
            'logs' => collect($logs)
                ->values()
                ->map(fn (array $log, int $index) => [
                    'number' => $this->pad(count($logs) - $index, 2),
                    'tone' => $log['tone'] ?? 'neutral',
                    'text' => $log['text'],
                ])
                ->all(),
        ];
    }

    private function pad(int $value, int $length = 3): string
    {
        return str_pad((string) $value, $length, '0', STR_PAD_LEFT);
    }
}
