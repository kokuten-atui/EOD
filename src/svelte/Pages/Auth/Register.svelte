<script lang="ts">
    import { Form, Link, page } from '@inertiajs/svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';
    import type { SharedProps } from '../../types';

    const errors = $derived(Object.values((page.props as unknown as SharedProps).errors ?? {}));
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

            <Form action="/register" method="post" class="auth-form" resetOnError={['password', 'password_confirmation']}>
                <label for="name">表示名</label>
                <!-- svelte-ignore a11y_autofocus -->
                <input id="name" name="name" type="text" autocomplete="name" required autofocus>

                <label for="email">メールアドレス</label>
                <input id="email" name="email" type="email" autocomplete="email" required>

                <label for="password">パスワード</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required>

                <label for="password_confirmation">パスワード（確認）</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

                <button class="primary-button" type="submit">アカウントを作成</button>
            </Form>

            <p class="form-footer">すでに登録済みの場合は <Link href="/login">ログイン</Link></p>
        </div>
    </section>
</AppLayout>
