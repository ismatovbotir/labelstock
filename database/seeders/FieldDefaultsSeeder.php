<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Support\FieldDefaults;
use Illuminate\Database\Seeder;

/**
 * Starting defaults for new listing forms. Only fills fields that have no default yet, so the
 * super admin's own choices (Parameters tab) are kept. Select values are English option names.
 */
class FieldDefaultsSeeder extends Seeder
{
    public const DEFAULTS = [
        'labels' => [
            'labels_across' => 1, 'gap' => 0,
            // Item parameters (what the label is) start empty so the seller picks them; liner colour is the exception.
            'label_color' => 'White', 'adhesive' => 'Permanent', 'core_material' => 'Paper (cardboard)',
            'liner_color' => 'White', 'winding' => 'Outside (face out)', 'perforation' => 'No',
        ],
        'rfid-labels' => ['rfid_encoding' => 'Blank'],
        'security-seal-labels-void' => ['seal_numbering' => 'None'],
        'thermal-paper' => [
            'paper_color' => 'White', 'paper_coating' => 'Standard (ECO)', 'core_material' => 'Paper (cardboard)', 'perforation' => 'No',
        ],
        'ribbons' => [
            'ink_side' => 'OUT',
            'core' => '1″ (25.4 mm)',
            'core_material' => 'Paper (cardboard)',
            'ribbon_color' => 'Black',
            'printhead_type' => 'Flat head',
        ],
        'printers' => ['dpi' => '203 dpi', 'interfaces' => ['USB'], 'media_handling' => ['Tear-off']],
        'pdas' => ['scan_engine' => '2D', 'pda_connectivity' => ['Wi-Fi', 'Bluetooth']],
        'scanners' => ['scanner_type' => 'Handheld', 'scan_engine' => '2D', 'connection' => 'USB', 'stand_included' => 'No'],
    ];

    /** Fields that always have a value (their default, no empty choice). Decided 2026-12-15. */
    public const REQUIRED = ['labels' => ['winding']];

    public function run(): void
    {
        foreach (self::REQUIRED as $slug => $codes) {
            if ($category = Category::where('slug', $slug)->first()) {
                \App\Models\Attribute::where('category_id', $category->id)->whereIn('code', $codes)->update(['is_required' => true]);
            }
        }
        foreach (self::DEFAULTS as $slug => $fields) {
            $category = Category::where('slug', $slug)->first(); // top-level or sub-category (its own fields)
            foreach ($fields as $code => $value) {
                $attribute = $category?->attributes()->with('options')->where('code', $code)->first();
                if ($attribute && $attribute->default_value === null) {
                    FieldDefaults::setByName($attribute, $value);
                }
            }
        }
    }
}
