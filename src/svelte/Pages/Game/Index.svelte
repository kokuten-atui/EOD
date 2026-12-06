<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import ActionPanel from '../../Components/Game/ActionPanel.svelte';
    import BagPanel from '../../Components/Game/BagPanel.svelte';
    import BonusPanel from '../../Components/Game/BonusPanel.svelte';
    import FieldPanel from '../../Components/Game/FieldPanel.svelte';
    import InsightRail from '../../Components/Game/InsightRail.svelte';
    import RecordGrid from '../../Components/Game/RecordGrid.svelte';
    import StatusRail from '../../Components/Game/StatusRail.svelte';
    import Topbar from '../../Components/Game/Topbar.svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';
    import type { GameIndexProps, SharedProps } from '../../types';

    let props: GameIndexProps = $props();

    const flash = $derived((page.props as unknown as SharedProps).flash);
    const successMessage = $derived(flash.game_success ?? flash.game_message);
</script>

<AppLayout title="ゲーム">
    <div class="game-screen">
        <Topbar run={props.run} />

        {#if successMessage}
            <div class="game-flash game-flash-success" role="status">{successMessage}</div>
        {/if}
        {#if flash.game_warning}
            <div class="game-flash game-flash-warning" role="alert">{flash.game_warning}</div>
        {/if}
        {#if flash.game_danger}
            <div class="game-flash game-flash-danger" role="alert">{flash.game_danger}</div>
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
</AppLayout>
