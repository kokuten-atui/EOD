<?php

namespace Tests\Browser;

use App\Models\GameRun;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithGame;
use Tests\DuskTestCase;

class AuthenticationAndResumeTest extends DuskTestCase
{
    use DatabaseTruncation;
    use InteractsWithGame;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/game')
                ->waitForLocation('/login')
                ->assertPathIs('/login');
        });
    }

    public function test_registered_user_plays_a_day_and_resumes_after_relogin(): void
    {
        $email = 'resume@example.test';

        $this->browse(function (Browser $browser) use ($email) {
            $user = $this->registerThroughBrowser($browser, $email);
            $bagItemId = $this->itemId('bread');

            // 寝ると空腹が 15〜25% 減るため、初期値(25)だと餓死しうる。乱数に左右されないよう余裕を持たせる。
            $this->runOf($user)->update(['hunger' => 60]);

            $browser->visit('/game')->waitFor('.game-screen');
            $this->assertSame('000', $this->dayCounter($browser));

            $this->chooseOption($browser, 'rest');
            $browser->press('次の日へ進む')
                ->waitForText('次の日へ進みました。');
            $this->assertSame('001', $this->dayCounter($browser));

            $this->runOf($user)->update(['bag_item_ids' => [$bagItemId]]);
            $browser->visit('/game')->waitFor('.game-screen')
                ->assertSeeIn('.game-bag-item h3', '食パン');

            $browser->press('ログアウト')
                ->waitForLocation('/login')
                ->waitFor('.auth-form')
                ->type('email', $email)
                ->type('password', self::PASSWORD)
                ->press('ログイン')
                ->waitForLocation('/game');

            $this->assertSame('001', $this->dayCounter($browser));
            $browser->assertSeeIn('.game-bag-item h3', '食パン');

            $run = $this->runOf($user);
            $this->assertSame(1, $run->day);
            $this->assertSame([$bagItemId], $run->bag_item_ids);
            $this->assertSame(1, GameRun::query()->where('user_id', $user->id)->count());
        });
    }
}
