<?php

use Illuminate\Support\Facades\Route;

// 画面は Svelte の SPA が描画する。ログイン状態による振り分けも SPA 側で行う。
Route::view('/', 'app');
Route::view('/login', 'app')->name('login');
Route::view('/register', 'app')->name('register');
Route::view('/game', 'app')->name('game');
Route::redirect('/dashboard', '/game')->name('dashboard');
