<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PHPOpenSourceSaver\JWTAuth\Http\Parser\AuthHeaders;
use PHPOpenSourceSaver\JWTAuth\Http\Parser\Parser;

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
        // JWT 本体はここで作らない。作ると JWT_SECRET が空のとき（CI で jwt:secret を実行する前など）に、
        // すべての artisan コマンドが鍵の検証で止まる。鍵を使わない Parser だけを設定する。
        // extend() は、Parser がまだ作られていなければ作られたときに、もう作られていればその場で適用される。
        $this->app->extend('tymon.jwt.parser', function (Parser $parser): Parser {
            return $parser->setChain([new AuthHeaders]);
        });
    }
}
