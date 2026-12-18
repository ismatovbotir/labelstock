<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Items for labels: Labels (and so its sub-categories) use global items; these parameters identify the item.
 * Everything else stays a batch parameter. The super admin changes roles in each category's Parameters tab.
 * Safe to run again (sets the flag and the listed roles only).
 */
class ItemRolesSeeder extends Seeder
{
    /** category slug => item parameter codes */
    public const ITEM_FIELDS = [
        'labels' => ['size', 'shape', 'material', 'label_color', 'label_color_code', 'adhesive', 'liner', 'liner_color'],
        'rfid-labels' => ['rfid_frequency', 'rfid_chip', 'rfid_inlay', 'rfid_memory'],
        'security-seal-labels-void' => ['seal_type', 'seal_pattern', 'seal_color'],
    ];

    /** Item parameters that keep a default value (decided 2026-12-15: label colour White, adhesive Permanent, liner colour White). */
    public const KEEP_DEFAULT = ['label_color', 'adhesive', 'liner', 'liner_color'];

    public function run(): void
    {
        Category::where('slug', 'labels')->whereNull('parent_id')->update(['uses_items' => true]);
        foreach (self::ITEM_FIELDS as $slug => $codes) {
            $category = Category::where('slug', $slug)->first();
            if ($category) {
                Attribute::where('category_id', $category->id)->whereIn('code', $codes)->update(['role' => Attribute::ROLE_ITEM]);
                // Label colour, adhesive and liner are always set (White / Permanent / Glassine unless the seller
                // picks another; a label without a liner is "Linerless", not an empty choice).
                Attribute::where('category_id', $category->id)->whereIn('code', ['label_color', 'adhesive', 'liner'])->update(['is_required' => true]);
                // The seller chooses what the label is on purpose: no preset values for item parameters.
                Attribute::where('category_id', $category->id)->whereIn('code', array_diff($codes, self::KEEP_DEFAULT))->update(['default_value' => null]);
            }
        }
    }
}
