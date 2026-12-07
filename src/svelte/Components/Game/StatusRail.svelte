<script lang="ts">
    import type { RunProps } from '../../types';

    let {
        run,
        pendingBonusLabel,
        nextBonusLabel,
    }: { run: RunProps; pendingBonusLabel: string | null; nextBonusLabel: string } = $props();
</script>

<aside class="game-rail game-status-rail" aria-label="ステータス">
    <div class="game-rail-heading">
        <strong>STATUS</strong>
        <span>02 GAUGES</span>
    </div>
    <section class="game-status-card">
        <div class="game-status-header">
            <span>HUNGER</span>
            <strong>{run.hunger}% / {run.maxHunger}%</strong>
        </div>
        <div class="game-gauge"><span style="width: {run.hungerPercent}%"></span></div>
        <p>0%で餓死。食事の量が、明日の余白になる。</p>
    </section>
    <section class="game-status-card">
        <div class="game-status-header">
            <span>HEALTH</span>
            <strong>{run.health}% / {run.maxHealth}%</strong>
        </div>
        <div class="game-gauge"><span style="width: {run.healthPercent}%"></span></div>
        <p>0%で衰弱死。毒と無理は、静かに積み上がる。</p>
    </section>
    <div class="game-badge {run.medicineTurns > 0 ? 'game-badge-active' : ''}">
        胃薬バフ：{run.medicineTurns > 0 ? '残り' + run.medicineTurns + '日' : 'なし'}
    </div>
    <div class="game-badge">
        {#if pendingBonusLabel}
            ボーナス選択待ち：DAY {pendingBonusLabel}
        {:else}
            次のボーナス：DAY {nextBonusLabel}
        {/if}
    </div>
</aside>
