<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithGame;
use Tests\DuskTestCase;

class DailyProgressAndBagTest extends DuskTestCase
{
    use DatabaseTruncation;
    use InteractsWithGame;

    public function test_getting_the_field_item_puts_it_in_the_bag_and_advances_the_day(): void
    {
        $this->browse(function (Browser $browser) {
            $user = $this->registerThroughBrowser($browser, 'get@example.test');
            $bread = $this->itemId('bread');
            $this->runOf($user)->update(['current_item_id' => $bread, 'hunger' => 60]);

            $browser->visit('/game')->waitFor('.game-screen')->assertSeeIn('.game-field-panel h1', '食パン');

            $this->chooseOption($browser, 'get');
            $browser->press('次の日へ進む')
                ->waitForText('次の日へ進みました。')
                ->assertSeeIn('.game-bag-item h3', '食パン');

            $run = $this->runOf($user);
            $this->assertSame(1, $run->day);
            $this->assertSame([$bread], $run->bag_item_ids);
        });
    }

    public function test_using_a_bag_item_removes_it_from_the_bag(): void
    {
        $this->browse(function (Browser $browser) {
            $user = $this->registerThroughBrowser($browser, 'use@example.test');
            $this->runOf($user)->update(['bag_item_ids' => [$this->itemId('bread')], 'day' => 4, 'hunger' => 40]);

            $browser->visit('/game')->waitFor('.game-screen')
                ->assertSeeIn('.game-bag-item h3', '食パン')
                ->press('使用する')
                ->waitForText('カバンは空です')
                ->assertDontSee('調合する');

            $run = $this->runOf($user);
            $this->assertSame([], $run->bag_item_ids);
            $this->assertSame(4, $run->day);
        });
    }

    public function test_rerolling_consumes_a_ticket(): void
    {
        $this->browse(function (Browser $browser) {
            $user = $this->registerThroughBrowser($browser, 'reroll@example.test');
            $this->runOf($user)->update(['reroll_tickets' => 1]);

            $browser->visit('/game')->waitFor('.game-screen')
                ->press('引き直す')
                ->waitForText('引き直しました。')
                ->assertSee('引き直し券 0枚');

            $run = $this->runOf($user);
            $this->assertSame(0, $run->reroll_tickets);
            $this->assertSame(0, $run->day);
        });
    }
}
