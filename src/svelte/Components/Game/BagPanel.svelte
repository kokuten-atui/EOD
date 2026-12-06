<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import type { GameIndexProps } from '../../types';
    import RecipeDirectory from './RecipeDirectory.svelte';

    let { run, bagItems, recipeSummary, recipeGroups }: Pick<GameIndexProps, 'run' | 'bagItems' | 'recipeSummary' | 'recipeGroups'> = $props();
</script>

<section class="game-bag-panel" aria-label="カバン">
    <div class="game-panel-heading">
        <div>
            <p class="game-panel-kicker">INVENTORY / {run.maxBagLabel} SLOTS</p>
            <h2>カバン</h2>
        </div>
        <span>{run.bagCount} / {run.maxBag}</span>
    </div>
    <Form id="combine-form" action="/game/combine" method="post">
        <input type="hidden" name="turn" value={run.turn}>
    </Form>
    {#if run.bagCount === 0}
        <p class="game-empty-state">カバンは空です。まずは何かを取得してください。</p>
    {:else}
        <div class="game-bag-grid">
            {#each bagItems as bagItem (bagItem.slot)}
                <article class="game-bag-item">
                    <div class="game-bag-item-head">
                        <span>{bagItem.category}</span>
                        <label class="game-select-item">
                            <input type="checkbox" name="slots[]" value={bagItem.slot} form="combine-form">
                            調合
                        </label>
                    </div>
                    <h3>{bagItem.name}</h3>
                    <p>{bagItem.description}</p>
                    <div class="game-bag-meta">{bagItem.meta}</div>
                    <Form action="/game/bag/use" method="post">
                        <input type="hidden" name="slot" value={bagItem.slot}>
                        <input type="hidden" name="turn" value={run.turn}>
                        <button class="game-secondary-button" type="submit" disabled={run.gameOver}>使用する</button>
                    </Form>
                </article>
            {/each}
        </div>
        <div class="game-combine-footer">
            <span>調合する素材を2つまたは3つ選択してください。</span>
            <button class="game-secondary-button" type="submit" form="combine-form" disabled={run.gameOver}>調合する</button>
        </div>
        <RecipeDirectory {recipeSummary} {recipeGroups} />
    {/if}
</section>
