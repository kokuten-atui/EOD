<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class GameController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('game.index', [
            'craftedItems' => $user->craftedItems()->orderBy('name')->get(),
            'survivalRecords' => $user->survivalRecords()
                ->latest('survival_days')
                ->latest('recorded_at')
                ->limit(10)
                ->get(),
        ]);
    }
}
