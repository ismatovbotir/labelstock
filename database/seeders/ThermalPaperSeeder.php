<?php

namespace Database\Seeders;

use App\Models\Category;

/**
 * Adds the Thermal paper category to a catalog that was seeded before it existed (after the Labels branch).
 * Safe to run again: does nothing when the category is already there.
 *   php artisan db:seed --class=ThermalPaperSeeder
 */
class ThermalPaperSeeder extends CatalogSeeder
{
    public function run(): void
    {
        if (Category::where('slug', 'thermal-paper')->exists()) {
            return;
        }

        $labels = Category::whereNull('parent_id')->where('slug', 'labels')->first();
        $sort = $labels ? (int) Category::where('id', $labels->id)->orWhere('parent_id', $labels->id)->max('sort') + 1 : 0;
        Category::whereNull('parent_id')->where('sort', '>=', $sort)->increment('sort');

        $this->createCategory($this->thermalPaper(), $sort);
    }
}
