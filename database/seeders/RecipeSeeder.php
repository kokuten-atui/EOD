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
            $normalizedIngredients = collect($ingredients)
                ->map(function ($ingredient): array {
                    return is_array($ingredient)
                        ? [
                            'source_key' => (string) ($ingredient['source_key'] ?? ''),
                            'quantity' => (int) ($ingredient['quantity'] ?? 1),
                        ]
                        : ['source_key' => (string) $ingredient, 'quantity' => 1];
                })
                ->values();

            if ($normalizedIngredients->contains(fn (array $ingredient): bool => $ingredient['source_key'] === '' || $ingredient['quantity'] < 1)) {
                throw new \InvalidArgumentException('Each recipe ingredient must define a source_key and a positive quantity.');
            }

            $ingredientKeys = $normalizedIngredients
                ->flatMap(fn (array $ingredient): array => array_fill(0, $ingredient['quantity'], $ingredient['source_key']))
                ->sort()
                ->values();
            $sourceKey = $ingredientKeys->implode('|');

            $recipe = Recipe::query()->where('source_key', $sourceKey)->first();
            if ($recipe === null) {
                $recipe = Recipe::query()
                    ->where('output_item_id', $outputItem->id)
                    ->with('ingredients.item')
                    ->get()
                    ->first(function (Recipe $candidate) use ($ingredientKeys): bool {
                        $candidateKeys = $candidate->ingredients
                            ->flatMap(fn ($ingredient): array => array_fill(
                                0,
                                (int) $ingredient->quantity,
                                $ingredient->item->source_key,
                            ))
                            ->sort()
                            ->values();

                        return $candidateKeys->all() === $ingredientKeys->all();
                    });
            }

            $recipe ??= new Recipe();
            $recipe->fill([
                'source_key' => $sourceKey,
                'output_item_id' => $outputItem->id,
            ]);
            $recipe->save();
            $recipe->ingredients()->delete();

            foreach ($normalizedIngredients as $ingredient) {
                $sourceKey = $ingredient['source_key'];
                $quantity = $ingredient['quantity'];

                $item = Item::query()->where('source_key', $sourceKey)->firstOrFail();
                $recipe->ingredients()->create([
                    'item_id' => $item->id,
                    'quantity' => $quantity,
                ]);
            }
        }
    }
}
