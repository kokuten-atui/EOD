<script lang="ts">
    import AppLayout from '../../Layouts/AppLayout.svelte';
    import { api } from '../../lib/api';
    import { setSession } from '../../lib/auth.svelte';
    import { navigate } from '../../lib/router.svelte';
    import type { AuthResponse, ValidationErrorResponse } from '../../types';

    let email = $state('');
    let password = $state('');

    let errors = $state<string[]>([]);
    let submitting = $state(false);

    async function submit(event: SubmitEvent): Promise<void> {
        event.preventDefault();

        if (submitting) {
            return;
        }

        submitting = true;

        try {
            const response = await api<AuthResponse | ValidationErrorResponse>('/api/auth/login', {
                method: 'POST',
                body: { email, password },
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
        } finally {
            submitting = false;
        }
    }
</script>

<AppLayout title="ログイン">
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

            {#if errors.length > 0}
                <div class="form-errors" role="alert">
                    {#each errors as error}
                        <p>{error}</p>
                    {/each}
                </div>
            {/if}

            <form class="auth-form" onsubmit={submit}>
                <label for="email">メールアドレス</label>
                <!-- svelte-ignore a11y_autofocus -->
                <input id="email" name="email" type="email" autocomplete="email" required autofocus bind:value={email}>

                <label for="password">パスワード</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required bind:value={password}>

                <button class="primary-button" type="submit">ログイン</button>
            </form>

            <p class="form-footer">アカウントがない場合は <a href="/register">新規登録</a></p>
        </div>
    </section>
</AppLayout>
