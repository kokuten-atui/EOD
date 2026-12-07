<script lang="ts">
    import { onMount } from 'svelte';
    import ActionPanel from '../../Components/Game/ActionPanel.svelte';
    import BagPanel from '../../Components/Game/BagPanel.svelte';
    import BonusPanel from '../../Components/Game/BonusPanel.svelte';
    import FieldPanel from '../../Components/Game/FieldPanel.svelte';
    import InsightRail from '../../Components/Game/InsightRail.svelte';
    import RecordGrid from '../../Components/Game/RecordGrid.svelte';
    import StatusRail from '../../Components/Game/StatusRail.svelte';
    import Topbar from '../../Components/Game/Topbar.svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';
    import { api } from '../../lib/api';
    import { formToPayload, provideGameActions } from '../../lib/gameActions';
    import type { GameActionResponse, GameIndexProps, GameMessage } from '../../types';

    let props = $state<GameIndexProps | null>(null);
    let flash = $state<GameMessage | null>(null);
    let busy = false;

    const successMessage = $derived(flash && (flash.tone === 'success' || flash.tone === 'message') ? flash.text : null);
    const warningMessage = $derived(flash?.tone === 'warning' ? flash.text : null);
    const dangerMessage = $derived(flash?.tone === 'danger' ? flash.text : null);

    onMount(async () => {
        const response = await api<{ game: GameIndexProps }>('/api/game');

        if (response.ok) {
            props = response.data.game;
        }
    });

    provideGameActions({
        async submit(path, event) {
            event.preventDefault();
            const form = event.currentTarget as HTMLFormElement;

            if (busy) {
                return;
            }

            busy = true;

            try {
                const response = await api<GameActionResponse>(path, {
                    method: 'POST',
                    body: formToPayload(form),
                });

                // 200（成功）・409（古い画面）・422（ルール上できない操作）は、メッセージと最新の状態が返る。
                if (response.data?.game) {
                    flash = response.data.message;
                    props = response.data.game;

                    // 調合で選んだ素材のチェックなど、操作後のカバンに合わなくなる入力を元に戻す。
                    form.reset();
                }
            } finally {
                busy = false;
            }
        },
    });
</script>

<AppLayout title="ゲーム">
    {#if props}
    <div class="game-screen">
        <Topbar run={props.run} />

        {#if successMessage}
            <div class="game-flash game-flash-success" role="status">{successMessage}</div>
        {/if}
        {#if warningMessage}
            <div class="game-flash game-flash-warning" role="alert">{warningMessage}</div>
        {/if}
        {#if dangerMessage}
            <div class="game-flash game-flash-danger" role="alert">{dangerMessage}</div>
        {/if}

        <main class="game-grid">
            <StatusRail run={props.run} pendingBonusLabel={props.pendingBonusLabel} nextBonusLabel={props.nextBonusLabel} />

            <section class="game-play-zone" aria-label="ゲームフィールド">
                <div class="game-section-heading">
                    <span>FIELD / TODAY'S FIND</span>
                    <strong>DAY {props.run.nextDayLabel}</strong>
                </div>

                <FieldPanel run={props.run} currentItem={props.currentItem} />

                {#if props.pendingBonusDay}
                    <BonusPanel run={props.run} pendingBonusLabel={props.pendingBonusLabel} bonusOptions={props.bonusOptions} />
                {/if}

                <ActionPanel run={props.run} pendingBonusDay={props.pendingBonusDay} />

                <BagPanel run={props.run} bagItems={props.bagItems} recipeSummary={props.recipeSummary} recipeGroups={props.recipeGroups} />

                <RecordGrid craftedItems={props.craftedItems} survivalRecords={props.survivalRecords} />
            </section>

            <InsightRail run={props.run} logs={props.logs} />
        </main>

        <footer class="game-footer">
            <span>EAT / GET / REST — SURVIVE ONE MORE DAY</span>
            <span>SERVER RUN / v1.0</span>
        </footer>
    </div>
    {/if}
</AppLayout>
