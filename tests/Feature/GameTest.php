<?php

namespace Tests\Feature;

use App\Models\GameRun;
use App\Models\Item;
use App\Models\SurvivalRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GameTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_game_run_is_created_for_an_authenticated_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('game'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Game/Index')
                ->has('run')
                ->where('run.dayLabel', '000')
                ->where('run.nextDayLabel', '001'));

        $this->assertDatabaseHas('game_runs', [
            'user_id' => $user->id,
            'day' => 0,
            'hunger' => 25,
            'health' => 50,
            'turn' => 1,
            'game_over' => false,
        ]);
    }

    public function test_a_daily_action_is_processed_by_the_server(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('game'));

        $this->actingAs($user)
            ->post(route('game.advance'), [
                'action' => 'rest',
                'turn' => 1,
            ])
            ->assertRedirect(route('game'));

        $run = GameRun::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertSame(1, $run->day);
        $this->assertSame(2, $run->turn);
        $this->assertSame(75, $run->health);
        $this->assertGreaterThanOrEqual(0, $run->hunger);
        $this->assertLessThan(25, $run->hunger);
    }

    public function test_an_existing_game_run_is_resumed_instead_of_replaced(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('game'));
        $run = GameRun::query()->where('user_id', $user->id)->firstOrFail();
        $run->update(['day' => 7, 'hunger' => 61, 'turn' => 14]);

        $this->actingAs($user)
            ->get(route('game'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Game/Index')
                ->where('run.dayLabel', '007')
                ->where('run.hunger', 61));

        $this->assertSame(1, GameRun::query()->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('game_runs', [
            'id' => $run->id,
            'day' => 7,
            'hunger' => 61,
            'turn' => 14,
        ]);
    }

    public function test_an_old_turn_cannot_advance_a_run_twice(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('game'));

        $this->actingAs($user)->post(route('game.advance'), [
            'action' => 'rest',
            'turn' => 1,
        ])->assertRedirect(route('game'));

        $this->actingAs($user)
            ->post(route('game.advance'), [
                'action' => 'rest',
                'turn' => 1,
            ])
            ->assertRedirect(route('game'))
            ->assertSessionHas('game_warning');

        $this->assertDatabaseHas('game_runs', [
            'user_id' => $user->id,
            'day' => 1,
            'turn' => 2,
        ]);
    }

    public function test_using_a_bag_item_does_not_advance_the_day(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('game'));
        $bread = Item::query()->where('source_key', 'bread')->firstOrFail();
        $run = GameRun::query()->where('user_id', $user->id)->firstOrFail();
        $run->update(['bag_item_ids' => [$bread->id], 'day' => 4]);

        $this->actingAs($user)
            ->post(route('game.bag.use'), [
                'slot' => 0,
                'turn' => $run->turn,
            ])
            ->assertRedirect(route('game'));

        $run->refresh();
        $this->assertSame(4, $run->day);
        $this->assertSame([], $run->bag_item_ids);
        $this->assertSame(2, $run->turn);
    }

    public function test_a_milestone_requires_bonus_selection_before_the_next_day(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('game'));
        $run = GameRun::query()->where('user_id', $user->id)->firstOrFail();
        $run->update(['day' => 29, 'turn' => 8]);

        $this->actingAs($user)
            ->post(route('game.advance'), [
                'action' => 'rest',
                'turn' => 8,
            ])
            ->assertRedirect(route('game'))
            ->assertSessionHas('game_warning');

        $run->refresh();
        $this->assertSame(29, $run->day);
        $this->assertSame(8, $run->turn);

        $this->actingAs($user)
            ->post(route('game.bonus'), [
                'bonus' => 'bag',
                'turn' => 8,
            ])
            ->assertRedirect(route('game'));

        $run->refresh();
        $this->assertSame(4, $run->max_bag);
        $this->assertSame(9, $run->turn);
        $this->assertContains(30, $run->bonus_days);
    }

    public function test_an_active_run_cannot_be_reset(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('game'));
        $run = GameRun::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->post(route('game.reset'), ['turn' => $run->turn])
            ->assertRedirect(route('game'))
            ->assertSessionHas('game_warning');

        $this->assertDatabaseHas('game_runs', [
            'id' => $run->id,
            'game_over' => false,
        ]);
    }

    public function test_two_items_can_be_combined_and_recorded_for_the_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('game'));

        $meat = Item::query()->where('source_key', 'rawMeat')->firstOrFail();
        $lighter = Item::query()->where('source_key', 'lighter')->firstOrFail();
        $grilledMeat = Item::query()->where('source_key', 'grilledMeat')->firstOrFail();
        $run = GameRun::query()->where('user_id', $user->id)->firstOrFail();
        $run->update(['bag_item_ids' => [$meat->id, $lighter->id]]);

        $this->actingAs($user)
            ->post(route('game.combine'), [
                'slots' => [0, 1],
                'turn' => $run->turn,
            ])
            ->assertRedirect(route('game'));

        $run->refresh();
        $this->assertSame([$grilledMeat->id], $run->bag_item_ids);
        $this->assertDatabaseHas('user_crafted_items', [
            'user_id' => $user->id,
            'item_id' => $grilledMeat->id,
        ]);
    }

    public function test_a_finished_run_creates_only_one_survival_record(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('game'));
        $run = GameRun::query()->where('user_id', $user->id)->firstOrFail();
        $run->update(['hunger' => 5]);

        $this->actingAs($user)
            ->post(route('game.advance'), [
                'action' => 'rest',
                'turn' => $run->turn,
            ])
            ->assertRedirect(route('game'));

        $run->refresh();
        $this->assertTrue($run->game_over);
        $this->assertSame(1, SurvivalRecord::query()->where('game_run_id', $run->id)->count());

        $this->actingAs($user)
            ->post(route('game.advance'), [
                'action' => 'rest',
                'turn' => $run->turn,
            ])
            ->assertRedirect(route('game'));

        $this->assertSame(1, SurvivalRecord::query()->where('game_run_id', $run->id)->count());
    }
}
