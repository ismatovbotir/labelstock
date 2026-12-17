<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\Category;
use App\Models\LabelShape;
use App\Services\ItemCatalog;
use Illuminate\Database\Seeder;

/**
 * Master data: the label items most often sold in Uzbekistan, approved and ready, so a seller finds the item in step 1
 * ("This is it") instead of creating a new one. White labels, permanent adhesive, glassine liner, white liner; rounded
 * corners for rectangles, plus a few round labels. No sellers, no batches. Safe to run again (an item is found by its key).
 * The super admin edits, merges or deletes them under Items.
 */
class StandardItemsSeeder extends Seeder
{
    /** material option (Uzbek base name) => sizes W×H mm (H null = round, Ø W) */
    public const ITEMS = [
        'Termo (direct thermal)' => [[30, 20], [40, 25], [43, 25], [40, 30], [58, 30], [58, 40], [58, 60], [75, 120], [100, 50], [100, 100], [100, 150]],
        'Termotransfer' => [[30, 20], [40, 25], [58, 40], [58, 60], [100, 50], [100, 100], [100, 150]],
        "Yarim yaltiroq qog'oz" => [[30, 20], [58, 40], [100, 150], [30, null], [40, null], [50, null]],
        'Polipropilen (PP)' => [[58, 40], [100, 150]],
    ];

    public function run(): void
    {
        $category = Category::where('slug', 'labels')->whereNull('parent_id')->first();
        if (! $category?->usesItems()) {
            return;
        }
        $fields = $category->fieldAttributes()->keyBy('code');
        $option = fn (string $code, string $value) => $fields->get($code)?->options->firstWhere('value', $value)?->id;
        $default = fn (string $code) => ($a = $fields->get($code)) instanceof Attribute ? $a->default_value : null;
        $rounded = LabelShape::where('slug', 'rounded-rectangle')->value('id') ?? LabelShape::where('slug', 'rectangle')->value('id');
        $round = LabelShape::where('slug', 'round')->value('id');

        $base = array_filter([
            $fields['label_color']->id ?? 0 => $default('label_color'),
            $fields['adhesive']->id ?? 0 => $default('adhesive'),
            $fields['liner_color']->id ?? 0 => $default('liner_color'),
            $fields['liner']->id ?? 0 => $option('liner', 'Glassin'),
        ], fn ($v, $k) => $k && $v, ARRAY_FILTER_USE_BOTH);

        $catalog = app(ItemCatalog::class);
        foreach (self::ITEMS as $material => $sizes) {
            $materialId = $option('material', $material);
            if (! $materialId) {
                continue;
            }
            foreach ($sizes as [$w, $h]) {
                $catalog->ensure($category, $base + [
                    $fields['material']->id => $materialId,
                    $fields['shape']->id => $h === null ? $round : $rounded,
                    $fields['size']->id => ['w' => $w, 'h' => $h ?? $w],
                ]);
            }
        }
    }
}
