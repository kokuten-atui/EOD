<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('game')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/game', [GameController::class, 'index'])->name('game');
    Route::post('/game/advance', [GameController::class, 'advance'])->name('game.advance');
    Route::post('/game/bonus', [GameController::class, 'confirmBonus'])->name('game.bonus');
    Route::post('/game/reroll', [GameController::class, 'reroll'])->name('game.reroll');
    Route::post('/game/bag/use', [GameController::class, 'useBagItem'])->name('game.bag.use');
    Route::post('/game/combine', [GameController::class, 'combine'])->name('game.combine');
    Route::post('/game/reset', [GameController::class, 'reset'])->name('game.reset');
    Route::get('/dashboard', fn () => redirect()->route('game'))->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
