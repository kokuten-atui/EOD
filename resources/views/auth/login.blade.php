@extends('layouts.app')

@section('title', 'ログイン')

@section('content')
    <section class="auth-layout">
        <div class="auth-copy">
            <p class="kicker">END OF DAY</p>
            <h1>今日を越える。</h1>
            <p>記録を残し、次の一日へ進むための EOD へ。</p>
        </div>

        <div class="form-panel">
            <div class="panel-heading">
                <p class="kicker">SIGN IN</p>
                <h2>ログイン</h2>
            </div>

            @if ($errors->any())
                <div class="form-errors" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="auth-form">
                @csrf
                <label for="email">メールアドレス</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>

                <label for="password">パスワード</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>

                <button class="primary-button" type="submit">ログイン</button>
            </form>

            <p class="form-footer">アカウントがない場合は <a href="{{ route('register') }}">新規登録</a></p>
        </div>
    </section>
@endsection