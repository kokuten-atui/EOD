<?php

namespace App\Http\Middleware;

use App\Services\JwtTokenIssuer;
use Closure;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\JWT;
use PHPOpenSourceSaver\JWTAuth\Token;
use Symfony\Component\HttpFoundation\Response;

/**
 * `auth:api` の後ろに置き、typ=access 以外のトークン（リフレッシュトークンなど）を 401 にする。
 */
class EnsureAccessToken
{
    public function __construct(private readonly JWT $jwt) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->jwt->parser()->setRequest($request)->parseToken();

        // トークンの取得元は Authorization ヘッダーだけ（AppServiceProvider）。ヘッダーがなければ、トークン以外の方法で認証済み。
        if ($token) {
            try {
                $type = $this->jwt->manager()->decode(new Token($token))
                    ->get(JwtTokenIssuer::TYPE_CLAIM);
            } catch (JWTException) {
                $type = null;
            }

            if ($type !== JwtTokenIssuer::TYPE_ACCESS) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
        }

        return $next($request);
    }
}
