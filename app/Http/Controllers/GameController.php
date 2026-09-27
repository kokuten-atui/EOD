<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Recipe;
use App\Services\GameService;
use App\Services\GameTurnMismatch;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use LogicException;

class GameController extends Controller
{
    public function __construct(private readonly GameService $gameService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $run = $this->gameService->startOrResume($user);
        $bagIds = $run->bag_item_ids ?? [];
        $itemsById = Item::query()->whereIn('id', $bagIds)->get()->keyBy('id');

        return view('game.index', [
            'run' => $run,
            'bagItems' => collect($bagIds)->map(fn (int $itemId) => $itemsById->get($itemId)),
            'craftedItems' => $user->craftedItems()->orderBy('name')->get(),
            'survivalRecords' => $user->survivalRecords()
                ->latest('survival_days')
                ->latest('recorded_at')
                ->limit(10)
                ->get(),
            'recipes' => Recipe::query()->with(['ingredients.item', 'outputItem'])->get(),
            'pendingBonusDay' => $this->gameService->pendingBonusDay($run),
            'nextBonusDay' => $this->gameService->nextBonusDay($run),
        ]);
    }

    public function advance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:eat,get,rest'],
            'turn' => ['required', 'integer', 'min:1'],
        ]);

        return $this->perform($request, fn () => $this->gameService->advance(
            $request->user(),
            $data['action'],
            (int) $data['turn'],
        ));
    }

    public function confirmBonus(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bonus' => ['required', 'in:hunger,health,bag,dangerLuck,goodLuck,reroll'],
            'turn' => ['required', 'integer', 'min:1'],
        ]);

        return $this->perform($request, fn () => $this->gameService->confirmBonus(
            $request->user(),
            $data['bonus'],
            (int) $data['turn'],
        ));
    }

    public function reroll(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'turn' => ['required', 'integer', 'min:1'],
        ]);

        return $this->perform($request, fn () => $this->gameService->reroll(
            $request->user(),
            (int) $data['turn'],
        ));
    }

    public function useBagItem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slot' => ['required', 'integer', 'min:0'],
            'turn' => ['required', 'integer', 'min:1'],
        ]);

        return $this->perform($request, fn () => $this->gameService->useBagItem(
            $request->user(),
            (int) $data['slot'],
            (int) $data['turn'],
        ));
    }

    public function combine(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slots' => ['required', 'array', 'min:2', 'max:3'],
            'slots.*' => ['required', 'integer', 'min:0'],
            'turn' => ['required', 'integer', 'min:1'],
        ]);

        return $this->perform($request, fn () => $this->gameService->combine(
            $request->user(),
            $data['slots'],
            (int) $data['turn'],
        ));
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'turn' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $this->gameService->reset($request->user(), (int) $data['turn']);
        } catch (GameTurnMismatch) {
            return redirect()->route('game')->with('game_warning', '画面が古いため、最新のランを表示しました。');
        } catch (LogicException) {
            return redirect()->route('game')->with('game_warning', 'ゲーム終了後にもう一度はじめられます。');
        }

        return redirect()->route('game')->with('game_message', '新しいランを開始しました。');
    }

    private function perform(Request $request, callable $operation): RedirectResponse
    {
        try {
            $result = $operation();
        } catch (GameTurnMismatch) {
            return redirect()->route('game')->with('game_warning', '画面が古いため、操作を反映しませんでした。最新の状態を表示しています。');
        }

        return redirect()->route('game')->with('game_'.$result['tone'], $result['message']);
    }
}
