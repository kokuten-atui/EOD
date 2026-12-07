<script lang="ts">
    import type { GameIndexProps } from '../../types';
    import { useGameActions } from '../../lib/gameActions';

    let { run, currentItem }: Pick<GameIndexProps, 'run' | 'currentItem'> = $props();

    const actions = useGameActions();
</script>

<article class="game-field-panel">
    <p class="game-item-kicker">CURRENT FIND</p>
    <h1>{currentItem?.name ?? 'アイテムなし'}</h1>
    <p>{currentItem?.description ?? 'フィールドにアイテムがありません。'}</p>
    <div class="game-field-meta">
        <span>引き直し券 {run.rerollTickets}枚</span>
        <form onsubmit={(event) => actions.submit('/api/game/reroll', event)}>
            <input type="hidden" name="turn" value={run.turn}>
            <button class="game-secondary-button" type="submit" disabled={run.gameOver || run.rerollTickets < 1}>引き直す / {run.rerollTickets}</button>
        </form>
    </div>
</article>
