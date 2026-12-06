<script lang="ts">
    import type { GameIndexProps } from '../../types';

    let { craftedItems, survivalRecords }: Pick<GameIndexProps, 'craftedItems' | 'survivalRecords'> = $props();
</script>

<section class="game-record-grid">
    <article class="game-record-panel">
        <div class="game-panel-heading">
            <div>
                <p class="game-panel-kicker">CRAFTED</p>
                <h2>作成済みアイテム</h2>
            </div>
            <span>{craftedItems.length}</span>
        </div>
        {#if craftedItems.length === 0}
            <p class="game-empty-state">まだ作成記録はありません。</p>
        {:else}
            <ul class="game-record-list">
                {#each craftedItems as item}
                    <li><span>{item.name}</span><small>{item.category}</small></li>
                {/each}
            </ul>
        {/if}
    </article>
    <article class="game-record-panel">
        <div class="game-panel-heading">
            <div>
                <p class="game-panel-kicker">SURVIVAL</p>
                <h2>生存記録</h2>
            </div>
            <span>{survivalRecords.length}</span>
        </div>
        {#if survivalRecords.length === 0}
            <p class="game-empty-state">まだ生存記録はありません。</p>
        {:else}
            <ul class="game-record-list">
                {#each survivalRecords as record}
                    <li><span>{record.survivalDays} 日</span><small>{record.endReason}</small></li>
                {/each}
            </ul>
        {/if}
    </article>
</section>
