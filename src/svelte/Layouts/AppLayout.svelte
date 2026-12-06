<script lang="ts">
    import { Form, Link, page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import type { SharedProps } from '../types';

    let { title, children }: { title: string; children: Snippet } = $props();

    const user = $derived((page.props as unknown as SharedProps).auth.user);
</script>

<svelte:head>
    <title>{title} | EOD</title>
</svelte:head>

<header class="site-header">
    <Link class="brand" href={user ? '/game' : '/login'}>
        <span class="brand-mark">E</span>
        <span>EOD</span>
    </Link>
    {#if user}
        <div class="account-bar">
            <span>{user.name}</span>
            <Form action="/logout" method="post">
                <button class="text-button" type="submit">ログアウト</button>
            </Form>
        </div>
    {/if}
</header>

<main class="page-shell">
    {@render children()}
</main>
