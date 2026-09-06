<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = require database_path('seeders/data/items.php');
        $fieldPool = require database_path('seeders/data/field_pool.php');
        $fieldWeights = array_count_values(array_map('strval', $fieldPool));

        foreach ($definitions as $definition) {
            $sourceKey = (string) ($definition['source_key'] ?? '');

            if ($sourceKey === '') {
                throw new \InvalidArgumentException('Each item definition must include a source_key.');
            }

            Item::updateOrCreate(
                ['source_key' => $sourceKey],
                [
                    'legacy_id' => $definition['legacy_id'] ?? null,
                    'name' => $definition['name'],
                    'description' => $definition['description'] ?? null,
                    'category' => $definition['category'],
                    'hunger_recovery' => $definition['hunger_recovery'] ?? 0,
                    'instant_death_rate' => $definition['instant_death_rate'] ?? 0,
                    'condition_change' => $definition['condition_change'] ?? 0,
                    'special_effect' => $definition['special_effect'] ?? null,
                    'field_spawn_weight' => $fieldWeights[$sourceKey] ?? ($definition['field_spawn_weight'] ?? 0),
                ],
            );
        }
    }
}
