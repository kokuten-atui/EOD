<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PHPOpenSourceSaver\JWTAuth\Http\Parser\AuthHeaders;
use PHPOpenSourceSaver\JWTAuth\JWT;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // トークンは Authorization: Bearer だけから読む（クエリ文字列・入力・cookie からは読まない）。
        $this->app->make(JWT::class)->parser()->setChain([new AuthHeaders]);
    }
}
