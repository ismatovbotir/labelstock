<?php

namespace Database\Seeders;

use App\Enums\AttributeType;
use App\Models\Category;

/**
 * Core material (plastic / paper) right after the core on roll goods: labels, thermal paper, ribbons.
 * Optional; empty for coreless rolls. Runs at the end of CatalogSeeder; safe to run again on older databases:
 *   php artisan db:seed --class=CoreMaterialSeeder
 */
class CoreMaterialSeeder extends CatalogSeeder
{
    /** category slug => the core field it follows */
    private const AFTER = ['labels' => 'core', 'thermal-paper' => 'paper_core', 'ribbons' => 'core'];

    public function run(): void
    {
        $row = [['Vtulka materiali', 'Core material', 'Материал втулки', '纸芯材质'], 'core_material', AttributeType::Select, null, false, null, [
            ['Plastik', 'Plastic', 'Пластик', '塑料'], ['Qog\'oz (karton)', 'Paper (cardboard)', 'Бумага (картон)', '纸（纸板）'],
        ]];

        foreach (self::AFTER as $slug => $core) {
            $category = Category::whereNull('parent_id')->where('slug', $slug)->first();
            if (! $category || $category->attributes()->where('code', 'core_material')->exists()) {
                continue;
            }
            $after = (int) ($category->attributes()->where('code', $core)->value('sort') ?? $category->attributes()->max('sort'));
            $category->attributes()->where('sort', '>', $after)->increment('sort');
            $this->createAttribute($category, $row, $after + 1);
        }
    }
}
