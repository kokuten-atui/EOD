<script lang="ts">
    import AppLayout from '../../Layouts/AppLayout.svelte';
    import { api } from '../../lib/api';
    import { setSession } from '../../lib/auth.svelte';
    import { navigate } from '../../lib/router.svelte';
    import type { AuthResponse, ValidationErrorResponse } from '../../types';

    let name = $state('');
    let email = $state('');
    let password = $state('');
    let passwordConfirmation = $state('');

    let errors = $state<string[]>([]);
    let submitting = $state(false);

    async function submit(event: SubmitEvent): Promise<void> {
        event.preventDefault();

        if (submitting) {
            return;
        }

        submitting = true;

        try {
            const response = await api<AuthResponse | ValidationErrorResponse>('/api/auth/register', {
                method: 'POST',
                body: { name, email, password, password_confirmation: passwordConfirmation },
                authenticated: false,
            });

            if (response.ok) {
                setSession(response.data as AuthResponse);
                navigate('/game');

                return;
            }

            // 項目ごとに先頭のメッセージだけを並べる。
            const fieldErrors = (response.data as ValidationErrorResponse | null)?.errors;
            errors = fieldErrors ? Object.values(fieldErrors).map((messages) => messages[0]) : ['送信に失敗しました。時間をおいてもう一度お試しください。'];
            password = '';
            passwordConfirmation = '';
        } finally {
            submitting = false;
        }
    }
</script>

<AppLayout title="新規登録">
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

            {#if errors.length > 0}
                <div class="form-errors" role="alert">
                    {#each errors as error}
                        <p>{error}</p>
                    {/each}
                </div>
            {/if}

            <form class="auth-form" onsubmit={submit}>
                <label for="name">表示名</label>
                <!-- svelte-ignore a11y_autofocus -->
                <input id="name" name="name" type="text" autocomplete="name" required autofocus bind:value={name}>

                <label for="email">メールアドレス</label>
                <input id="email" name="email" type="email" autocomplete="email" required bind:value={email}>

                <label for="password">パスワード</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required bind:value={password}>

                <label for="password_confirmation">パスワード（確認）</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required bind:value={passwordConfirmation}>

                <button class="primary-button" type="submit">アカウントを作成</button>
            </form>

            <p class="form-footer">すでに登録済みの場合は <a href="/login">ログイン</a></p>
        </div>
    </section>
</AppLayout>
