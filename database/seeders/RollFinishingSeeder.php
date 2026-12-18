<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\Category;

/**
 * Brings a catalog seeded earlier up to date: black mark (+ step, height), notch (one side / both / center + step,
 * height, width), hole
 * (+ diameter) and perforation; "Hang tag" purpose; "Thermal paper and tags" name; no "None" options (an
 * empty field means none). Safe to run again.
 *   php artisan db:seed --class=RollFinishingSeeder
 */
class RollFinishingSeeder extends CatalogSeeder
{
    public function run(): void
    {
        foreach (['labels', 'thermal-paper'] as $slug) {
            $category = Category::whereNull('parent_id')->where('slug', $slug)->first();
            if (! $category) {
                continue;
            }
            $rows = $this->rollFinishing($slug);
            $codes = array_column($rows, 1);

            // Old "None" options go, unless a listing uses one.
            Attribute::where('category_id', $category->id)->whereIn('code', ['black_mark', 'perforation'])->get()
                ->each(fn (Attribute $a) => $a->options->filter(fn ($o) => $o->t('value', 'en') === 'None')
                    ->each(fn ($o) => \DB::table('listing_attribute_values')->where('attribute_option_id', $o->id)->exists() ?: $o->delete()));

            // Missing fields are added in order; existing ones get the current names.
            foreach ($rows as $i => $row) {
                $existing = $category->attributes()->where('code', $row[1])->first();
                if ($existing) {
                    $existing->setTranslations('name', $this->tr($row[0]))->save();
                    // Same options in the same order: bring their wording up to date.
                    $options = $existing->options()->orderBy('sort')->get();
                    if ($row[6] !== [] && $options->count() === count($row[6])) {
                        $options->each(fn ($o, $k) => $o->setTranslations('value', $this->tr($row[6][$k]))->save());
                    } elseif ($row[6] !== [] && $options->count() < count($row[6])) {
                        // New options (notch: Center) are added after the existing ones.
                        $known = $options->map(fn ($o) => $o->t('value', 'en'))->all();
                        foreach ($row[6] as $option) {
                            $tr = $this->tr($option);
                            if (! in_array($tr['en'], $known, true)) {
                                $existing->options()->make(['sort' => $existing->options()->max('sort') + 1])->setTranslations('value', $tr)->save();
                            }
                        }
                    }
                } else {
                    $this->createAttribute($category, $row, 0);
                }
            }
            $base = (int) $category->attributes()->whereNotIn('code', $codes)->max('sort');
            foreach ($codes as $i => $code) {
                $category->attributes()->where('code', $code)->update(['sort' => $base + 1 + $i]);
            }
        }

        if ($paper = Category::where('slug', 'thermal-paper')->first()) {
            $paper->setTranslations('name', $this->tr(self::THERMAL_PAPER_NAME))->save();
            $purpose = $paper->attributes()->where('code', 'paper_purpose')->first();
            if ($purpose && ! $purpose->options->contains(fn ($o) => $o->t('value', 'en') === 'Hang tag')) {
                $purpose->options()->make(['sort' => $purpose->options->count()])->setTranslations('value', $this->tr($this->hangTag()))->save();
            }
        }
    }
}
