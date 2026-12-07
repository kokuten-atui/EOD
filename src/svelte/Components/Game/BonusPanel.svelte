<script lang="ts">
    import type { GameIndexProps } from '../../types';
    import { useGameActions } from '../../lib/gameActions';

    let { run, pendingBonusLabel, bonusOptions }: Pick<GameIndexProps, 'run' | 'pendingBonusLabel' | 'bonusOptions'> = $props();

    const actions = useGameActions();
</script>

<section class="game-bonus-panel" aria-label="日数ボーナス">
    <div class="game-panel-heading">
        <div>
            <p class="game-panel-kicker">MILESTONE / CHOOSE ONE</p>
            <h2>日数ボーナス</h2>
        </div>
        <span>DAY {pendingBonusLabel}</span>
    </div>
    <p class="game-panel-copy">次の行動を始める前に、ひとつだけボーナスを選んでください。</p>
    <form onsubmit={(event) => actions.submit('/api/game/bonus', event)}>
        <input type="hidden" name="turn" value={run.turn}>
        <div class="game-bonus-options">
            {#each bonusOptions as option (option.key)}
                <label class="game-bonus-option">
                    <input type="radio" name="bonus" value={option.key} required>
                    <strong>{option.name}</strong>
                    <span>{option.detail}</span>
                </label>
            {/each}
        </div>
        <button class="game-primary-button" type="submit">このボーナスを選ぶ</button>
    </form>
</section>
