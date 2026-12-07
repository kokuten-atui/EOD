<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use PHPOpenSourceSaver\JWTAuth\JWT;

abstract class TestCase extends BaseTestCase
{
    protected $seed = true;

    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * 同じテストの中で別のトークンのリクエストを続けて送るとき、前のリクエストの認証の状態を持ち越さないようにする。
     * （本番では、リクエストごとにアプリケーションが作り直される。）
     */
    protected function forgetAuthState(): void
    {
        $this->app->make('auth')->forgetGuards();
        $this->app->make(JWT::class)->unsetToken();
    }
}
