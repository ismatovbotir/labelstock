<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Master data everywhere: catalog (categories, parameters, label shapes, related categories), standard label items, the
 * knowledge articles and the starting home banners. Demo companies, logins and batches only outside production; on the server create the super
 * admin with `php artisan labelstock:make-admin`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CatalogSeeder::class,
            StandardItemsSeeder::class,
            KnowledgeArticlesSeeder::class,
            BannersSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
            // Demo label batches under their global items.
            Artisan::call('items:build');
        }
    }
}
