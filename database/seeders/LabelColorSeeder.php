<?php

namespace Database\Seeders;

use App\Models\Category;

/**
 * Adds the label colour fields (white / transparent / colored + colour code or Pantone) to Labels in an existing
 * database, right after Material. Safe to run again.
 *   php artisan db:seed --class=LabelColorSeeder
 */
class LabelColorSeeder extends CatalogSeeder
{
    public function run(): void
    {
        $labels = Category::whereNull('parent_id')->where('slug', 'labels')->first();
        if (! $labels || $labels->attributes()->where('code', 'label_color')->exists()) {
            return;
        }
        $after = (int) ($labels->attributes()->where('code', 'material')->value('sort') ?? $labels->attributes()->max('sort'));
        $labels->attributes()->where('sort', '>', $after)->increment('sort', 2);
        foreach ($this->labelColor() as $i => $row) {
            $this->createAttribute($labels, $row, $after + 1 + $i);
        }
    }
}
