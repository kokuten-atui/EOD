<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Recipe;
use Illuminate\Database\Seeder;

class RecipeSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = require database_path('seeders/data/recipes.php');

        foreach ($definitions as $definition) {
            $outputKey = (string) ($definition['output'] ?? '');
            $ingredients = $definition['ingredients'] ?? [];

            if ($outputKey === '' || ! is_array($ingredients) || count($ingredients) < 2 || count($ingredients) > 3) {
                throw new \InvalidArgumentException('Each recipe must define an output and two or three ingredients.');
            }

            $outputItem = Item::query()->where('source_key', $outputKey)->firstOrFail();
            $recipe = Recipe::firstOrCreate(['output_item_id' => $outputItem->id]);
            $recipe->ingredients()->delete();

            foreach ($ingredients as $ingredient) {
                $sourceKey = is_array($ingredient)
                    ? (string) ($ingredient['source_key'] ?? '')
                    : (string) $ingredient;
                $quantity = is_array($ingredient) ? ($ingredient['quantity'] ?? 1) : 1;

                if ($sourceKey === '' || (int) $quantity < 1) {
                    throw new \InvalidArgumentException('Each recipe ingredient must define a source_key and a positive quantity.');
                }

                $item = Item::query()->where('source_key', $sourceKey)->firstOrFail();
                $recipe->ingredients()->create([
                    'item_id' => $item->id,
                    'quantity' => $quantity,
                ]);
            }
        }
    }
}
