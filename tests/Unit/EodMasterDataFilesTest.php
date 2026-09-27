<?php

namespace Tests\Unit;

use Tests\TestCase;

class EodMasterDataFilesTest extends TestCase
{
    public function test_master_data_sources_return_arrays(): void
    {
        $items = require database_path('seeders/data/items.php');
        $fieldPool = require database_path('seeders/data/field_pool.php');
        $recipes = require database_path('seeders/data/recipes.php');

        $this->assertNotEmpty($items);
        $this->assertNotEmpty($fieldPool);
        $this->assertNotEmpty($recipes);
        $this->assertCount(count($items), collect($items)->unique('source_key'));
    }

    public function test_recipe_ingredient_combinations_are_unique(): void
    {
        $recipes = require database_path('seeders/data/recipes.php');
        $keys = collect($recipes)->map(function (array $recipe): string {
            $ingredients = collect($recipe['ingredients'])
                ->flatMap(fn ($ingredient): array => is_array($ingredient)
                    ? array_fill(0, (int) ($ingredient['quantity'] ?? 1), (string) ($ingredient['source_key'] ?? ''))
                    : [(string) $ingredient])
                ->sort()
                ->values();

            return $ingredients->implode('|');
        });

        $this->assertCount($keys->count(), $keys->unique());
    }
}
