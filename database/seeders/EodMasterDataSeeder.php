<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class EodMasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ItemSeeder::class,
            RecipeSeeder::class,
        ]);
    }
}
