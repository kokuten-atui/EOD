<script lang="ts">
    import type { RunProps } from '../../types';

    let { run }: { run: RunProps } = $props();
</script>

<header class="game-topbar">
    <div>
        <p class="game-eyebrow">ENDLESS SURVIVAL / FIELD MANUAL 01</p>
        <p class="game-brand-title">EOD</p>
    </div>
    <div class="game-topbar-tools">
        <div class="game-counter">
            <span>DAYS ALIVE</span>
            <strong>{run.dayLabel}</strong>
        </div>
        <div class="game-counter game-counter-bag">
            <span>BAG / MAX {run.maxBagLabel}</span>
            <strong>{run.bagCount}<small>/ {run.maxBag}</small></strong>
        </div>
    </div>
</header>
