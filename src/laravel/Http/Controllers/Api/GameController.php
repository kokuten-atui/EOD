<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Recipe;
use App\Models\User;
use App\Services\GamePageProps;
use App\Services\GameService;
use App\Services\GameTurnMismatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LogicException;

class GameController extends Controller
{
    public function __construct(
        private readonly GameService $gameService,
        private readonly GamePageProps $pageProps,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json(['game' => $this->state($this->user($request))]);
    }

    public function advance(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:eat,get,rest'],
            'turn' => ['required', 'integer', 'min:1'],
        ]);

        return $this->perform($request, fn () => $this->gameService->advance(
            $this->user($request),
            $data['action'],
            (int) $data['turn'],
        ));
    }

    public function confirmBonus(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bonus' => ['required', 'in:hunger,health,bag,dangerLuck,goodLuck,reroll'],
            'turn' => ['required', 'integer', 'min:1'],
        ]);

        return $this->perform($request, fn () => $this->gameService->confirmBonus(
            $this->user($request),
            $data['bonus'],
            (int) $data['turn'],
        ));
    }

    public function reroll(Request $request): JsonResponse
    {
        $data = $request->validate([
            'turn' => ['required', 'integer', 'min:1'],
        ]);

        return $this->perform($request, fn () => $this->gameService->reroll(
            $this->user($request),
            (int) $data['turn'],
        ));
    }

    public function useBagItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slot' => ['required', 'integer', 'min:0'],
            'turn' => ['required', 'integer', 'min:1'],
        ]);

        return $this->perform($request, fn () => $this->gameService->useBagItem(
            $this->user($request),
            (int) $data['slot'],
            (int) $data['turn'],
        ));
    }

    public function combine(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slots' => ['required', 'array', 'min:2', 'max:3'],
            'slots.*' => ['required', 'integer', 'min:0'],
            'turn' => ['required', 'integer', 'min:1'],
        ]);

        return $this->perform($request, fn () => $this->gameService->combine(
            $this->user($request),
            $data['slots'],
            (int) $data['turn'],
        ));
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'turn' => ['required', 'integer', 'min:1'],
        ]);

        return $this->perform($request, function () use ($request, $data): array {
            $this->gameService->reset($this->user($request), (int) $data['turn']);

            return ['tone' => 'message', 'message' => '新しいランを開始しました。'];
        }, 'ゲーム終了後にもう一度はじめられます。');
    }

    /**
     * 操作を実行し、メッセージとゲームの状態をまとめて返す。
     *
     * @param  callable(): array{message: string, tone: string}  $operation
     */
    private function perform(Request $request, callable $operation, string $notAllowedMessage = '現在の状態ではその操作はできません。'): JsonResponse
    {
        try {
            $result = $operation();
        } catch (GameTurnMismatch) {
            return $this->respond($request, 'warning', '画面が古いため、操作を反映しませんでした。最新の状態を表示しています。', 409);
        } catch (LogicException) {
            return $this->respond($request, 'warning', $notAllowedMessage, 422);
        }

        return $this->respond($request, $result['tone'], $result['message']);
    }

    private function respond(Request $request, string $tone, string $text, int $status = 200): JsonResponse
    {
        return response()->json([
            'message' => ['tone' => $tone, 'text' => $text],
            'game' => $this->state($this->user($request)),
        ], $status);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function state(User $user): array
    {
        $run = $this->gameService->startOrResume($user);
        $bagIds = $run->bag_item_ids ?? [];
        $itemsById = Item::query()->whereIn('id', $bagIds)->get()->keyBy('id');

        return $this->pageProps->build(
            $run,
            collect($bagIds)->map(fn (int $itemId) => $itemsById->get($itemId)),
            $user->craftedItems()->orderBy('name')->get(),
            $user->survivalRecords()
                ->latest('survival_days')
                ->latest('recorded_at')
                ->limit(10)
                ->get(),
            Recipe::query()->with(['ingredients.item', 'outputItem'])->get(),
            $this->gameService->pendingBonusDay($run),
            $this->gameService->nextBonusDay($run),
        );
    }
}
