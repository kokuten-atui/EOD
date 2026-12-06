<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? ['name' => $user->name] : null,
            ],
            'flash' => [
                'game_success' => $request->session()->get('game_success'),
                'game_message' => $request->session()->get('game_message'),
                'game_warning' => $request->session()->get('game_warning'),
                'game_danger' => $request->session()->get('game_danger'),
            ],
        ];
    }
}
