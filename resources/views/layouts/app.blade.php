<!doctype html>
<html lang="ja">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', 'EOD') | {{ config('app.name', 'EOD') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700|space-grotesk:500,600,700" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('css/eod.css') }}">
    </head>
    <body>
        <header class="site-header">
            <a class="brand" href="{{ auth()->check() ? route('game') : route('login') }}">
                <span class="brand-mark">E</span>
                <span>EOD</span>
            </a>
            @auth
                <div class="account-bar">
                    <span>{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="text-button" type="submit">ログアウト</button>
                    </form>
                </div>
            @endauth
        </header>

        <main class="page-shell">
            @yield('content')
        </main>
    </body>
</html>