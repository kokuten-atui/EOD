@extends('layouts.app')

@section('title', '新規登録')

@section('content')
    <section class="auth-layout">
        <div class="auth-copy">
            <p class="kicker">NEW RUNNER</p>
            <h1>記録を始める。</h1>
            <p>あなたの生存日数と作成記録を、このアカウントに保存します。</p>
        </div>

        <div class="form-panel">
            <div class="panel-heading">
                <p class="kicker">CREATE ACCOUNT</p>
                <h2>新規登録</h2>
            </div>

            @if ($errors->any())
                <div class="form-errors" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="auth-form">
                @csrf
                <label for="name">表示名</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus>

                <label for="email">メールアドレス</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>

                <label for="password">パスワード</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required>

                <label for="password_confirmation">パスワード（確認）</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

                <button class="primary-button" type="submit">アカウントを作成</button>
            </form>

            <p class="form-footer">すでに登録済みの場合は <a href="{{ route('login') }}">ログイン</a></p>
        </div>
    </section>
@endsection