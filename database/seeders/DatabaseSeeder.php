<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Master data everywhere: places (countries, regions, cities), catalog (categories, parameters, label shapes, related categories), standard label items, the
 * knowledge articles, the starting home banners and the first super admin from .env (ADMIN_EMAIL / ADMIN_PASSWORD, production
 * too). Demo companies, logins and batches only outside production. `php artisan labelstock:make-admin` still adds more admins.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PlacesSeeder::class,
            CatalogSeeder::class,
            StandardItemsSeeder::class,
            KnowledgeArticlesSeeder::class,
            BannersSeeder::class,
            SuperAdminSeeder::class,
        ]);

        // The LabelStock bot is always telegram_bots #1; sellers' bots come after it.
        \App\Models\TelegramBot::main();

        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
            // Demo label batches under their global items.
            Artisan::call('items:build');
        }
    }
}
