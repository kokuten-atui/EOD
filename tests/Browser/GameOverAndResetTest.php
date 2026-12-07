<?php

namespace Tests\Browser;

use App\Models\GameRun;
use App\Models\SurvivalRecord;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithGame;
use Tests\DuskTestCase;

class GameOverAndResetTest extends DuskTestCase
{
    use DatabaseTruncation;
    use InteractsWithGame;

    public function test_starvation_records_survival_and_a_new_run_can_start(): void
    {
        $this->browse(function (Browser $browser) {
            $user = $this->registerThroughBrowser($browser, 'dead@example.test');
            // 寝ると空腹が 15 以上減るので、5 なら必ず餓死する。
            $this->runOf($user)->update(['hunger' => 5, 'health' => 80]);

            $browser->visit('/game')->waitFor('.game-screen');
            $this->chooseOption($browser, 'rest');
            $browser->press('次の日へ進む')
                ->waitFor('.game-over-panel')
                ->assertSeeIn('.game-over-panel', '餓死');

            $run = $this->runOf($user);
            $this->assertTrue($run->game_over);
            $this->assertSame(1, SurvivalRecord::query()->where('user_id', $user->id)->count());
            $this->assertDatabaseHas('survival_records', [
                'user_id' => $user->id,
                'survival_days' => $run->day,
                'end_reason' => '餓死',
            ]);

            $browser->press('もう一度はじめる')
                ->waitUntilMissing('.game-over-panel');

            $newRun = GameRun::query()->where('user_id', $user->id)->firstOrFail();
            $this->assertSame(0, $newRun->day);
            $this->assertFalse($newRun->game_over);
            $this->assertSame('000', $this->dayCounter($browser));
            $browser->assertSeeIn('.game-record-grid', '餓死');
        });
    }
}
