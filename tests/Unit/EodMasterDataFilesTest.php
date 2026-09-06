<?php

namespace Tests\Unit;

use Tests\TestCase;

class EodMasterDataFilesTest extends TestCase
{
    public function test_master_data_sources_return_arrays(): void
    {
        $sources = [
            database_path('seeders/data/items.php'),
            database_path('seeders/data/field_pool.php'),
            database_path('seeders/data/recipes.php'),
        ];

        foreach ($sources as $source) {
            $this->assertIsArray(require $source);
        }
    }
}
