<?php

namespace Tests\Browser\Concerns;

use App\Models\GameRun;
use App\Models\Item;
use App\Models\User;
use Laravel\Dusk\Browser;

trait InteractsWithGame
{
    protected const PASSWORD = 'password-e2e-1234';

    /**
     * 画面から新規登録し、game 画面に到達したユーザーを返す。
     */
    protected function registerThroughBrowser(Browser $browser, string $email): User
    {
        $browser->visit('/register')
            ->waitFor('.auth-form')
            ->type('name', 'E2E Runner')
            ->type('email', $email)
            ->type('password', self::PASSWORD)
            ->type('password_confirmation', self::PASSWORD)
            ->press('アカウントを作成')
            ->waitForLocation('/game')
            ->assertSee('今日の行動を選ぶ');

        return User::query()->where('email', $email)->firstOrFail();
    }

    protected function runOf(User $user): GameRun
    {
        return GameRun::query()->where('user_id', $user->id)->firstOrFail();
    }

    protected function itemId(string $sourceKey): int
    {
        return Item::query()->where('source_key', $sourceKey)->firstOrFail()->id;
    }

    /**
     * 行動・ボーナスのラジオは opacity: 0 で隠れているため、ラベルをクリックして選ぶ。
     */
    protected function chooseOption(Browser $browser, string $value): void
    {
        $browser->click('label:has(input[value="'.$value.'"])');
    }

    protected function dayCounter(Browser $browser): string
    {
        return trim($browser->text('.game-counter strong'));
    }
}
