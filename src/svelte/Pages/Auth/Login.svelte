<script lang="ts">
    import { Form, Link, page } from '@inertiajs/svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';
    import type { SharedProps } from '../../types';

    const errors = $derived(Object.values((page.props as unknown as SharedProps).errors ?? {}));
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

            <Form action="/login" method="post" class="auth-form" resetOnError={['password']}>
                <label for="email">メールアドレス</label>
                <!-- svelte-ignore a11y_autofocus -->
                <input id="email" name="email" type="email" autocomplete="email" required autofocus>

                <label for="password">パスワード</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>

                <button class="primary-button" type="submit">ログイン</button>
            </Form>

            <p class="form-footer">アカウントがない場合は <Link href="/register">新規登録</Link></p>
        </div>
    </section>
</AppLayout>
