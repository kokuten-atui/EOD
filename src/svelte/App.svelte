<script lang="ts">
    import { onMount } from 'svelte';
    import { initAuth, session } from './lib/auth.svelte';
    import { interceptLinkClick, navigate, route } from './lib/router.svelte';
    import Login from './Pages/Auth/Login.svelte';
    import Register from './Pages/Auth/Register.svelte';
    import GameIndex from './Pages/Game/Index.svelte';

    onMount(() => {
        void initAuth();
    });

    /** 今のパスとログイン状態から、描画する画面を決める。リダイレクトが必要なときは null。 */
    const view = $derived.by(() => {
        if (!session.ready) {
            return null;
        }

        if (route.path === '/game') {
            return session.user ? 'game' : null;
        }

        if (route.path === '/login' || route.path === '/register') {
            return session.user ? null : route.path === '/login' ? 'login' : 'register';
        }

        return null;
    });

    $effect(() => {
        if (!session.ready || view !== null) {
            return;
        }

        // /game を未ログインで開いた、ログイン済みで /login・/register を開いた、/ やその他のパスを開いた場合。
        navigate(session.user ? '/game' : '/login', { replace: true });
    });
</script>

<svelte:window onclick={interceptLinkClick} />

{#if view === 'login'}
    <Login />
{:else if view === 'register'}
    <Register />
{:else if view === 'game'}
    <GameIndex />
{/if}
