<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\JWT;
use PHPOpenSourceSaver\JWTAuth\Token;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * アクセストークンとリフレッシュトークンの発行・検証・無効化と、リフレッシュトークンの cookie を扱う。
 *
 * どちらも JWT で、カスタムクレーム `typ` で区別する。
 * リフレッシュトークンは jwt-auth のブラックリストで無効にする（使い捨て）。
 */
class JwtTokenIssuer
{
    public const COOKIE_NAME = 'refresh_token';

    public const COOKIE_PATH = '/api/auth';

    public const TYPE_CLAIM = 'typ';

    public const TYPE_ACCESS = 'access';

    public const TYPE_REFRESH = 'refresh';

    private const REFRESH_TTL_MINUTES = 20160;

    public function __construct(private readonly JWT $jwt) {}

    /**
     * アクセストークンを発行し、リフレッシュトークンの cookie を付けた認証成功の応答を返す。
     */
    public function respondWithTokens(Request $request, User $user, int $status = 200): JsonResponse
    {
        $accessTtl = (int) config('jwt.ttl');

        return response()->json([
            'access_token' => $this->mint($user, self::TYPE_ACCESS, $accessTtl),
            'token_type' => 'bearer',
            'expires_in' => $accessTtl * 60,
            'user' => ['name' => $user->name],
        ], $status)->withCookie($this->refreshCookie(
            $request,
            $this->mint($user, self::TYPE_REFRESH, self::REFRESH_TTL_MINUTES),
        ));
    }

    /**
     * cookie のリフレッシュトークンを検証して使用済みにし、そのユーザーを返す。
     * 無い・無効・期限切れ・使用済み・typ が違う場合は null。
     */
    public function consumeRefreshToken(Request $request): ?User
    {
        $raw = $request->cookie(self::COOKIE_NAME);

        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $token = new Token($raw);

        try {
            $payload = $this->jwt->manager()->decode($token);

            if ($payload->get(self::TYPE_CLAIM) !== self::TYPE_REFRESH) {
                return null;
            }

            $user = User::query()->find($payload->get('sub'));

            if ($user === null) {
                return null;
            }

            // 検証から無効化までの間に同じトークンが同時に使われても、通すのは 1 回だけにする。
            // Cache::add() はキーがまだないときだけ書き込めるので、2 回目以降は false になる。
            $secondsUntilExpiry = max(1, (int) $payload->get('exp') - time());

            if (! Cache::add('jwt:refresh-consumed:'.$payload->get('jti'), true, $secondsUntilExpiry)) {
                return null;
            }

            $this->jwt->manager()->invalidate($token);
        } catch (JWTException) {
            return null;
        }

        return $user;
    }

    /**
     * ログアウト時に、cookie のリフレッシュトークンと Authorization のアクセストークン（あれば）を無効にする。
     */
    public function revokeRequestTokens(Request $request): void
    {
        $tokens = [$request->cookie(self::COOKIE_NAME), $request->bearerToken()];

        foreach ($tokens as $raw) {
            if (! is_string($raw) || $raw === '') {
                continue;
            }

            try {
                $this->jwt->manager()->invalidate(new Token($raw));
            } catch (JWTException) {
                // 期限切れ・不正・無効化済みのトークンは、これ以上できることがない。
            }
        }
    }

    public function forgetRefreshCookie(): Cookie
    {
        return new Cookie(self::COOKIE_NAME, '', 1, self::COOKIE_PATH, null, false, true, false, Cookie::SAMESITE_STRICT);
    }

    private function refreshCookie(Request $request, string $token): Cookie
    {
        return new Cookie(
            self::COOKIE_NAME,
            $token,
            now()->addMinutes(self::REFRESH_TTL_MINUTES),
            self::COOKIE_PATH,
            null,
            $request->isSecure(),
            true,
            false,
            Cookie::SAMESITE_STRICT,
        );
    }

    /**
     * 種類（typ）と有効期限（分）を指定してトークンを作る。
     * jwt-auth の Factory は ttl とクレームを保持し続けるため、使い終わったら元に戻す。
     */
    private function mint(User $user, string $type, int $ttlMinutes): string
    {
        $factory = $this->jwt->factory();
        $defaultTtl = $factory->getTTL();

        try {
            $factory->setTTL($ttlMinutes);

            return $this->jwt->customClaims([self::TYPE_CLAIM => $type])->fromUser($user);
        } finally {
            $factory->setTTL($defaultTtl);
            $this->jwt->customClaims([]);
        }
    }
}
