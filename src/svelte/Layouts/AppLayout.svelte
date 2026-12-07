<script lang="ts">
    import type { Snippet } from 'svelte';
    import { logout, session } from '../lib/auth.svelte';
    import { navigate } from '../lib/router.svelte';

    let { title, children }: { title: string; children: Snippet } = $props();

    const user = $derived(session.user);

    async function submitLogout(event: SubmitEvent): Promise<void> {
        event.preventDefault();
        await logout();
        navigate('/login');
    }
</script>

<svelte:head>
    <title>{title} | EOD</title>
</svelte:head>

<header class="site-header">
    <a class="brand" href={user ? '/game' : '/login'}>
        <span class="brand-mark">E</span>
        <span>EOD</span>
    </a>
    {#if user}
        <div class="account-bar">
            <span>{user.name}</span>
            <form onsubmit={submitLogout}>
                <button class="text-button" type="submit">ログアウト</button>
            </form>
        </div>
    {/if}
</header>

<main class="page-shell">
    {@render children()}
</main>
