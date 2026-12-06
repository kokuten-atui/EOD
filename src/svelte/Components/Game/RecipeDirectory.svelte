<script lang="ts">
    import type { GameIndexProps } from '../../types';

    let { recipeSummary, recipeGroups }: Pick<GameIndexProps, 'recipeSummary' | 'recipeGroups'> = $props();
</script>

<div class="game-recipe-directory">
    <div class="game-recipe-heading">
        <strong>レシピ一覧</strong>
        <span>2素材 {recipeSummary.twoIngredientCount} / 3素材 {recipeSummary.threeIngredientCount}</span>
    </div>
    {#each recipeGroups as group (group.ingredientCount)}
        <section class="game-recipe-group">
            <div class="game-recipe-group-heading">
                <strong>{group.ingredientCount}素材レシピ</strong>
                <span>{group.patternCount} PATTERNS</span>
            </div>
            {#each group.recipes as recipe}
                <div class="game-recipe-entry">
                    <span>{recipe.label}</span>
                    {#if recipe.crafted}
                        <small>作成済み</small>
                    {/if}
                </div>
            {/each}
        </section>
    {/each}
</div>
