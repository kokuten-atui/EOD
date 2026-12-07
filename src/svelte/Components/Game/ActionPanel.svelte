<script lang="ts">
    import type { GameIndexProps } from '../../types';
    import { useGameActions } from '../../lib/gameActions';

    let { run, pendingBonusDay }: Pick<GameIndexProps, 'run' | 'pendingBonusDay'> = $props();

    const actions = useGameActions();
</script>

<section class="game-action-panel" aria-label="行動選択">
    <div class="game-panel-heading">
        <div>
            <p class="game-panel-kicker">ONE ACTION / ONE DAY</p>
            <h2>今日の行動を選ぶ</h2>
        </div>
        <span>{run.gameOver ? 'RUN ENDED' : 'RUN LIVE'}</span>
    </div>
    <form onsubmit={(event) => actions.submit('/api/game/advance', event)}>
        <input type="hidden" name="turn" value={run.turn}>
        <div class="game-action-options">
            <label>
                <input type="radio" name="action" value="eat" checked>
                <strong>食べる</strong>
                <span>目の前のアイテムを消費。空腹と体調に効果。</span>
            </label>
            <label>
                <input type="radio" name="action" value="get">
                <strong>取得する</strong>
                <span>{run.bagFull ? 'カバン満杯。取得しても破棄されます。' : 'カバンへ保管。空腹度は基本5〜10%減少。'}</span>
            </label>
            <label>
                <input type="radio" name="action" value="rest">
                <strong>寝る</strong>
                <span>体調+25%。空腹度は15〜25%減少。</span>
            </label>
        </div>
        <div class="game-action-footer">
            <p>食べるか取得するか寝ると、1日が進みます。連続スルー：{run.passes}回。</p>
            <button class="game-primary-button" type="submit" disabled={run.gameOver || !!pendingBonusDay}>次の日へ進む</button>
        </div>
    </form>
</section>
