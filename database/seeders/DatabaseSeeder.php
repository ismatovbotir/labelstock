<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CatalogSeeder::class,
            DemoSeeder::class,
            KnowledgeArticlesSeeder::class,
        ]);
        // Demo label batches under their global items.
        \Illuminate\Support\Facades\Artisan::call('items:build');
    }
}
