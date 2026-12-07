<script lang="ts">
    import type { GameIndexProps } from '../../types';
    import { useGameActions } from '../../lib/gameActions';

    let { run, logs }: Pick<GameIndexProps, 'run' | 'logs'> = $props();

    const actions = useGameActions();
</script>

<aside class="game-rail game-insight-rail" aria-label="サバイバル情報">
    <section class="game-log-panel">
        <div class="game-rail-heading"><strong>LAST REPORT</strong><span>newest first</span></div>
        <div class="game-log-list">
            {#each logs as log}
                <div class="game-log-entry game-log-{log.tone}">
                    <span>{log.number}</span>
                    <p>{log.text}</p>
                </div>
            {/each}
        </div>
    </section>
    <div class="game-rail-heading"><strong>RUN STATUS</strong><span>MONO / LIVE</span></div>
    <section class="game-insight-block">
        <p class="game-insight-title">CONSECUTIVE PASSES</p>
        <strong class="game-pass-count">{run.passes}</strong>
        <p>食べるか寝るとリセット。増えるほど一日の空腹消費が重くなる。</p>
    </section>
    <section class="game-insight-block">
        <p class="game-insight-title">FIELD PROCEDURE</p>
        <ol>
            <li>目の前のアイテムを読む</li>
            <li>食べる / 取得 / 寝るを決める</li>
            <li>夜を越えて次の品へ進む</li>
        </ol>
    </section>
    <section class="game-insight-block game-luck-block">
        <p class="game-insight-title">FIELD LUCK</p>
        <p>危険 -{run.dangerLuckPercent}% / 良品 +{run.goodLuckPercent}%</p>
        <p>引き直し券 {run.rerollTickets}枚</p>
    </section>
    {#if run.gameOver}
        <section class="game-over-panel">
            <span>RUN TERMINATED</span>
            <strong>{run.endReason}</strong>
            <p>{run.endDescription}</p>
            <form onsubmit={(event) => actions.submit('/api/game/reset', event)}>
                <input type="hidden" name="turn" value={run.turn}>
                <button class="game-primary-button" type="submit">もう一度はじめる</button>
            </form>
        </section>
    {/if}
</aside>
