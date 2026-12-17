<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryLink;
use Illuminate\Database\Seeder;

/**
 * Starting "goes well with" links (the super admin edits them under Related categories). Options by English name.
 * Adds only links that are missing.
 */
class CategoryLinksSeeder extends Seeder
{
    /** [source slug, when code => English option | null, target slug, target code => English option | null] */
    public const LINKS = [
        ['labels', ['material' => 'Thermal transfer'], 'ribbons', null],
        ['labels', ['material' => 'Thermal transfer'], 'printers', ['print_method' => 'Thermal transfer']],
        ['labels', ['material' => 'Direct thermal'], 'printers', null],
        ['ribbons', null, 'labels', ['material' => 'Thermal transfer']],
        ['ribbons', null, 'printers', ['print_method' => 'Thermal transfer']],
        ['printers', ['print_method' => 'Thermal transfer'], 'ribbons', null],
        ['printers', null, 'labels', null],
        ['thermal-paper', null, 'printers', ['printer_class' => 'Receipt (POS)']],
        ['pdas', null, 'scanners', null],
        ['scanners', null, 'pdas', null],
    ];

    public function run(): void
    {
        foreach (self::LINKS as $i => [$from, $when, $to, $with]) {
            $source = Category::where('slug', $from)->first();
            $target = Category::where('slug', $to)->first();
            if (! $source || ! $target) {
                continue;
            }
            $data = [
                'category_id' => $source->id, 'when_option_id' => $this->option($source, $when),
                'target_category_id' => $target->id, 'target_option_id' => $this->option($target, $with),
            ];
            if (($when && ! $data['when_option_id']) || ($with && ! $data['target_option_id'])) {
                continue; // option not in this database
            }
            CategoryLink::firstOrCreate($data, ['sort' => $i + 1]);
        }
    }

    private function option(Category $category, ?array $pair): ?int
    {
        if ($pair === null) {
            return null;
        }
        $code = array_key_first($pair);
        $attribute = $category->fieldAttributes()->firstWhere('code', $code);

        return $attribute?->options->first(fn ($o) => $o->t('value', 'en') === $pair[$code])?->id;
    }
}
