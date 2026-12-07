<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GameController;
use App\Http\Middleware\EnsureAccessToken;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::middleware(['auth:api', EnsureAccessToken::class])->prefix('game')->group(function () {
    Route::get('/', [GameController::class, 'index']);
    Route::post('/advance', [GameController::class, 'advance']);
    Route::post('/bonus', [GameController::class, 'confirmBonus']);
    Route::post('/reroll', [GameController::class, 'reroll']);
    Route::post('/bag/use', [GameController::class, 'useBagItem']);
    Route::post('/combine', [GameController::class, 'combine']);
    Route::post('/reset', [GameController::class, 'reset']);
});
