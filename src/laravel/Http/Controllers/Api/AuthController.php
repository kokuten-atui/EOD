<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\JwtTokenIssuer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly JwtTokenIssuer $tokens) {}

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create($data);

        return $this->tokens->respondWithTokens($request, $user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $guard = Auth::guard('api');

        if (! $guard->validate($credentials)) {
            throw ValidationException::withMessages([
                'email' => 'メールアドレスまたはパスワードが正しくありません。',
            ]);
        }

        $user = User::query()->where('email', $credentials['email'])->firstOrFail();

        return $this->tokens->respondWithTokens($request, $user);
    }

    public function refresh(Request $request): JsonResponse
    {
        // ヘッダのない要求は外部サイトから送られた可能性があるので、cookie には触れずに断る。
        if ($request->header('X-Requested-With') !== 'XMLHttpRequest') {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $user = $this->tokens->consumeRefreshToken($request);

        if ($user === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401)
                ->withCookie($this->tokens->forgetRefreshCookie());
        }

        return $this->tokens->respondWithTokens($request, $user);
    }

    public function logout(Request $request): Response
    {
        $this->tokens->revokeRequestTokens($request);

        return response()->noContent()->withCookie($this->tokens->forgetRefreshCookie());
    }
}
