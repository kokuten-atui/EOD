<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\SurvivalRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_away_from_the_game(): void
    {
        $this->get(route('game'))
            ->assertRedirect(route('login'));
    }

    public function test_a_user_can_register(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => '新しい生存者',
            'email' => 'survivor@example.com',
            'password' => 'strong-pass',
            'password_confirmation' => 'strong-pass',
        ]);

        $response->assertRedirect(route('game'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'survivor@example.com',
        ]);
    }

    public function test_a_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create([
            'email' => 'survivor@example.com',
            'password' => 'strong-pass',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'strong-pass',
        ])->assertRedirect(route('game'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'survivor@example.com',
            'password' => 'strong-pass',
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'survivor@example.com',
                'password' => 'wrong-pass',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_the_game_shows_only_the_authenticated_users_records(): void
    {
        $currentUser = User::factory()->create();
        $otherUser = User::factory()->create();
        $currentItem = Item::create([
            'source_key' => 'current-item',
            'name' => '現在のアイテム',
            'category' => 'food',
        ]);
        $otherItem = Item::create([
            'source_key' => 'other-item',
            'name' => '別ユーザーのアイテム',
            'category' => 'food',
        ]);

        $currentUser->craftedItems()->attach($currentItem);
        $otherUser->craftedItems()->attach($otherItem);
        SurvivalRecord::create([
            'user_id' => $currentUser->id,
            'survival_days' => 4,
            'end_reason' => '疲労',
        ]);
        SurvivalRecord::create([
            'user_id' => $otherUser->id,
            'survival_days' => 99,
            'end_reason' => '別の記録',
        ]);

        $this->actingAs($currentUser)
            ->get(route('game'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Game/Index')
                ->has('craftedItems', 1)
                ->where('craftedItems.0.name', '現在のアイテム')
                ->has('survivalRecords', 1)
                ->where('survivalRecords.0.survivalDays', 4)
                ->where('survivalRecords.0.endReason', '疲労'));
    }
}
