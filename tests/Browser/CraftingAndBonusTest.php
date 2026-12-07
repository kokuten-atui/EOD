<?php

namespace Tests\Browser;

use App\Models\UserCraftedItem;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithGame;
use Tests\DuskTestCase;

class CraftingAndBonusTest extends DuskTestCase
{
    use DatabaseTruncation;
    use InteractsWithGame;

    public function test_two_items_are_combined_and_recorded(): void
    {
        $this->browse(function (Browser $browser) {
            $user = $this->registerThroughBrowser($browser, 'craft@example.test');
            $grilledMeat = $this->itemId('grilledMeat');
            $this->runOf($user)->update([
                'bag_item_ids' => [$this->itemId('rawMeat'), $this->itemId('lighter')],
            ]);

            $browser->visit('/game')->waitFor('.game-screen')
                ->check('slots[]', '0')
                ->check('slots[]', '1')
                ->press('調合する')
                ->waitUntilMissing('.game-bag-grid .game-bag-item:nth-child(2)')
                ->assertSeeIn('.game-bag-item h3', '焼き肉');

            $this->assertSame([$grilledMeat], $this->runOf($user)->bag_item_ids);
            $this->assertSame(1, UserCraftedItem::query()
                ->where('user_id', $user->id)
                ->where('item_id', $grilledMeat)
                ->count());
        });
    }

    public function test_day_30_bonus_blocks_progress_until_selected(): void
    {
        $this->browse(function (Browser $browser) {
            $user = $this->registerThroughBrowser($browser, 'bonus@example.test');
            $this->runOf($user)->update(['day' => 29, 'hunger' => 90, 'health' => 90]);
            $maxBag = $this->runOf($user)->max_bag;

            $browser->visit('/game')->waitFor('.game-screen')
                ->assertSee('このボーナスを選ぶ')
                ->assertButtonDisabled('次の日へ進む');

            $this->chooseOption($browser, 'bag');
            $browser->press('このボーナスを選ぶ')
                ->waitUntilMissingText('このボーナスを選ぶ')
                ->assertButtonEnabled('次の日へ進む');

            $run = $this->runOf($user);
            $this->assertSame($maxBag + 1, $run->max_bag);
            $this->assertContains(30, $run->bonus_days);
        });
    }
}
