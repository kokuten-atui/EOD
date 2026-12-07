<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\SurvivalRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_use_the_game_api(): void
    {
        $this->getJson('/api/game')->assertUnauthorized();
        $this->postJson('/api/game/advance', ['action' => 'rest', 'turn' => 1])->assertUnauthorized();
    }

    public function test_the_spa_pages_are_served_without_authentication(): void
    {
        foreach (['/', '/login', '/register', '/game'] as $path) {
            $this->get($path)->assertOk()->assertSee('<div id="app"></div>', false);
        }

        $this->get('/dashboard')->assertRedirect('/game');
    }

    public function test_a_user_can_register_and_is_logged_in(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => '新しい生存者',
            'email' => 'survivor@example.com',
            'password' => 'strong-pass',
            'password_confirmation' => 'strong-pass',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'user' => ['name']])
            ->assertJsonPath('token_type', 'bearer')
            ->assertJsonPath('expires_in', 900)
            ->assertJsonPath('user.name', '新しい生存者');
        $this->assertRefreshCookie($response);
        $this->assertDatabaseHas('users', ['email' => 'survivor@example.com']);

        $this->forgetAuthState();
        $this->withToken($response->json('access_token'))
            ->getJson('/api/game')
            ->assertOk();
    }

    public function test_registration_is_validated(): void
    {
        User::factory()->create(['email' => 'survivor@example.com']);

        $this->postJson('/api/auth/register', [
            'name' => '',
            'email' => 'survivor@example.com',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_logging_in_returns_an_access_token_and_a_refresh_cookie(): void
    {
        $this->createSurvivor();

        $response = $this->login();

        $response->assertOk()
            ->assertJsonPath('token_type', 'bearer')
            ->assertJsonPath('expires_in', 900)
            ->assertJsonPath('user.name', '生存者');
        $this->assertRefreshCookie($response);

        $this->assertSame(
            ['typ' => 'access', 'minutes' => 15],
            $this->claimsOf($response->json('access_token')),
        );
        $this->assertSame(
            ['typ' => 'refresh', 'minutes' => 20160],
            $this->claimsOf($this->refreshTokenOf($response)),
        );
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->createSurvivor();

        $this->postJson('/api/auth/login', [
            'email' => 'survivor@example.com',
            'password' => 'wrong-pass',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'メールアドレスまたはパスワードが正しくありません。')
            ->assertCookieMissing('refresh_token');
    }

    public function test_refreshing_returns_a_new_pair_and_a_used_refresh_token_cannot_be_reused(): void
    {
        $this->createSurvivor();
        $login = $this->login();
        $oldRefresh = $this->refreshTokenOf($login);

        $refreshed = $this->refresh($oldRefresh);

        $refreshed->assertOk()
            ->assertJsonPath('user.name', '生存者');
        $this->assertRefreshCookie($refreshed);
        $this->assertNotSame($oldRefresh, $this->refreshTokenOf($refreshed));
        $this->assertNotSame($login->json('access_token'), $refreshed->json('access_token'));

        $this->refresh($oldRefresh)
            ->assertUnauthorized()
            ->assertCookieExpired('refresh_token');

        // 新しいリフレッシュトークンは使える。
        $this->refresh($this->refreshTokenOf($refreshed))->assertOk();
    }

    public function test_refreshing_without_a_cookie_is_rejected(): void
    {
        $this->postJson('/api/auth/refresh', [], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertUnauthorized();
    }

    public function test_an_access_token_cannot_be_used_to_refresh(): void
    {
        $this->createSurvivor();
        $login = $this->login();

        $this->refresh($login->json('access_token'))->assertUnauthorized();
    }

    public function test_a_refresh_token_cannot_call_the_game_api(): void
    {
        $this->createSurvivor();
        $login = $this->login();

        $this->forgetAuthState();
        $this->withToken($this->refreshTokenOf($login))
            ->getJson('/api/game')
            ->assertUnauthorized();

        $this->forgetAuthState();
        $this->withToken($this->refreshTokenOf($login))
            ->postJson('/api/game/advance', ['action' => 'rest', 'turn' => 1])
            ->assertUnauthorized();
    }

    public function test_an_access_token_is_read_only_from_the_authorization_header(): void
    {
        $this->createSurvivor();
        $accessToken = $this->login()->json('access_token');

        $this->forgetAuthState();
        $this->getJson('/api/game?token='.$accessToken)->assertUnauthorized();

        $this->forgetAuthState();
        $this->withCredentials()
            ->withUnencryptedCookie('token', $accessToken)
            ->getJson('/api/game')
            ->assertUnauthorized();

        $this->forgetAuthState();
        $this->withToken($accessToken)->getJson('/api/game')->assertOk();
    }

    public function test_a_refresh_without_the_ajax_header_is_rejected(): void
    {
        $this->createSurvivor();
        $login = $this->login();

        $this->withCredentials()
            ->withUnencryptedCookie('refresh_token', $this->refreshTokenOf($login))
            ->postJson('/api/auth/refresh')
            ->assertUnauthorized();

        // 拒否されても、リフレッシュトークンは使用済みにならない。
        $this->refresh($this->refreshTokenOf($login))->assertOk();
    }

    public function test_the_refresh_token_stops_working_after_logout(): void
    {
        $this->createSurvivor();
        $login = $this->login();
        $refreshToken = $this->refreshTokenOf($login);

        $this->forgetAuthState();
        $this->withToken($login->json('access_token'))
            ->withCredentials()
            ->withUnencryptedCookie('refresh_token', $refreshToken)
            ->postJson('/api/auth/logout')
            ->assertNoContent()
            ->assertCookieExpired('refresh_token');

        $this->refresh($refreshToken)->assertUnauthorized();

        $this->forgetAuthState();
        $this->withToken($login->json('access_token'))
            ->getJson('/api/game')
            ->assertUnauthorized();
    }

    public function test_logging_out_without_a_cookie_succeeds(): void
    {
        $this->postJson('/api/auth/logout')->assertNoContent();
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

        $this->actingAs($currentUser, 'api')
            ->getJson('/api/game')
            ->assertOk()
            ->assertJsonCount(1, 'game.craftedItems')
            ->assertJsonPath('game.craftedItems.0.name', '現在のアイテム')
            ->assertJsonCount(1, 'game.survivalRecords')
            ->assertJsonPath('game.survivalRecords.0.survivalDays', 4)
            ->assertJsonPath('game.survivalRecords.0.endReason', '疲労');
    }

    private function createSurvivor(): User
    {
        return User::factory()->create([
            'name' => '生存者',
            'email' => 'survivor@example.com',
            'password' => 'strong-pass',
        ]);
    }

    private function login(): TestResponse
    {
        return $this->postJson('/api/auth/login', [
            'email' => 'survivor@example.com',
            'password' => 'strong-pass',
        ]);
    }

    private function refresh(string $refreshToken): TestResponse
    {
        $this->forgetAuthState();

        return $this->withCredentials()
            ->withUnencryptedCookie('refresh_token', $refreshToken)
            ->postJson('/api/auth/refresh', [], ['X-Requested-With' => 'XMLHttpRequest']);
    }

    private function refreshTokenOf(TestResponse $response): string
    {
        $cookie = $response->getCookie('refresh_token', false);
        $this->assertNotNull($cookie);

        return $cookie->getValue();
    }

    private function assertRefreshCookie(TestResponse $response): void
    {
        $cookie = $response->getCookie('refresh_token', false);

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame(Cookie::SAMESITE_STRICT, $cookie->getSameSite());
        $this->assertSame('/api/auth', $cookie->getPath());
        $this->assertFalse($cookie->isSecure());
        $this->assertNotSame('', $cookie->getValue());
    }

    /**
     * トークンの typ と、発行から期限までの分数を返す。
     *
     * @return array{typ: string, minutes: int}
     */
    private function claimsOf(string $jwt): array
    {
        $payload = json_decode(base64_decode(strtr(explode('.', $jwt)[1], '-_', '+/')), true);

        return ['typ' => $payload['typ'], 'minutes' => intdiv($payload['exp'] - $payload['iat'], 60)];
    }
}
