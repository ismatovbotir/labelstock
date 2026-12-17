<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AttributeType;
use App\Models\Attribute;
use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Producer lists (decided 2026-12-15): Chinese producers first, then the others in their order.
 * Labels → Raw material producer; Thermal paper → Paper producer; Ribbons → Brand. An "Other" option ends each list.
 * Idempotent: adds the paper field and Korea as origin on older databases, adds missing producers (matched by English
 * name) and re-sorts; the super admin edits the lists later under Parameters.
 */
class MaterialProducersSeeder extends Seeder
{
    /** Labels → raw material producer: Chinese first (sources checked 2026-12-15; Fasson, UPM Raflatac seen in Uzbekistan). */
    public const LABELS = [
        ['Guanhao High-Tech', 'Guanhao High-Tech', 'Guanhao High-Tech', '冠豪高新'],
        'Shanghai Jinda', 'Yongyi Adhesive', 'Zhongshan Fuzhou',
        'Avery Dennison (Fasson)', 'UPM Raflatac', 'Fedrigoni (Ritrama)', 'Herma', 'Lintec', 'Mitsubishi HiTec Paper', 'Koehler',
    ];

    /** Thermal paper → paper producer: Chinese, then Koehler (seen in Uzbekistan), Hansol (Korea) and the others. */
    public const PAPER = [
        ['Guanhao High-Tech', 'Guanhao High-Tech', 'Guanhao High-Tech', '冠豪高新'],
        'Koehler', 'Hansol Paper', 'Mitsubishi HiTec Paper', 'Jujo Thermal', 'Oji Paper', 'Ricoh',
    ];

    /** Ribbons → brand: Chinese makers first, then world brands. */
    public const RIBBONS = [
        ['Todaytec', 'Todaytec', 'Todaytec', '天地数码 (Todaytec)'], 'Sunavin',
        'Armor (Inkanto)', 'DNP', 'Ricoh', 'Fujicopian', 'TSC', 'Zebra', 'ITW', 'IIMAK', 'Sony (Dexerials)', 'Honeywell',
    ];

    /** Earlier suggestions that research did not back up: removed when no listing uses them. */
    public const DROPPED = ['Jianghe Paper', 'Chenming Paper', 'Sun Paper', 'APP China (Gold East)'];

    /** Old name => new name (listings move to the new option). */
    public const RENAMES = ['Avery Dennison' => 'Avery Dennison (Fasson)', 'Sony' => 'Sony (Dexerials)'];

    /** Last in every list: the seller types the name (or leaves it empty for the company brand). */
    public const OTHER = ['Boshqa', 'Other', 'Другой', '其他'];

    public function run(): void
    {
        $this->order('labels', 'material_producer', self::LABELS);
        $this->order('ribbons', 'ribbon_brand', self::RIBBONS);

        $paper = Category::where('slug', 'thermal-paper')->first();
        if (! $paper) {
            return;
        }
        $origin = Attribute::where('category_id', $paper->id)->where('code', 'paper_origin')->first();
        if (! Attribute::where('category_id', $paper->id)->where('code', 'paper_producer')->exists()) {
            $sort = $origin?->sort ?? (int) Attribute::where('category_id', $paper->id)->max('sort') + 1;
            Attribute::where('category_id', $paper->id)->where('sort', '>=', $sort)->increment('sort');
            $paper->attributes()->make([
                'code' => 'paper_producer', 'type' => AttributeType::Select, 'is_required' => false, 'is_filterable' => true,
                'in_name' => false, 'sort' => $sort,
            ])->setTranslations('name', ['uz' => 'Ishlab chiqaruvchi', 'en' => 'Paper producer', 'ru' => 'Производитель бумаги', 'zh' => '纸张生产商'])->save();
        }
        $this->order('thermal-paper', 'paper_producer', self::PAPER);

        if ($origin && ! $origin->options->contains(fn ($o) => $o->t('value', 'en') === 'South Korea')) {
            $origin->options()->make(['sort' => (int) $origin->options->max('sort') + 1])
                ->setTranslations('value', ['uz' => 'Janubiy Koreya', 'en' => 'South Korea', 'ru' => 'Южная Корея', 'zh' => '韩国'])->save();
        }
    }

    /** Puts $first at the top of the attribute's options (adding the missing ones); the rest keep their order. */
    private function order(string $slug, string $code, array $first): void
    {
        $category = Category::where('slug', $slug)->first();
        $attribute = $category ? Attribute::where('category_id', $category->id)->where('code', $code)->first() : null;
        if (! $attribute) {
            return;
        }
        $attribute->options()->get()
            ->filter(fn ($o) => in_array($o->t('value', 'en'), self::DROPPED, true)
                && ! \App\Models\ListingAttributeValue::where('attribute_option_id', $o->id)->exists())
            ->each->delete();
        foreach (self::RENAMES as $old => $new) {
            $options = $attribute->options()->get();
            if (! $from = $options->first(fn ($o) => $o->t('value', 'en') === $old)) {
                continue;
            }
            if ($to = $options->first(fn ($o) => $o->t('value', 'en') === $new)) {
                \App\Models\ListingAttributeValue::where('attribute_option_id', $from->id)->update(['attribute_option_id' => $to->id]);
                $from->delete();
            } else {
                $from->setTranslations('value', array_fill_keys(['uz', 'en', 'ru', 'zh'], $new))->save();
            }
        }
        $options = $attribute->options()->get();
        $sort = 0;
        $ids = [];
        foreach ($first as $names) {
            $names = is_string($names) ? array_fill(0, 4, $names) : $names;
            $option = $options->first(fn ($o) => $o->t('value', 'en') === $names[1])
                ?? $attribute->options()->make()->setTranslations('value', array_combine(['uz', 'en', 'ru', 'zh'], $names));
            $option->sort = $sort++;
            $option->save();
            $ids[] = $option->id;
        }
        $other = $options->first(fn ($o) => $o->t('value', 'en') === 'Other')
            ?? $attribute->options()->make()->setTranslations('value', array_combine(['uz', 'en', 'ru', 'zh'], self::OTHER));
        foreach ($options->whereNotIn('id', [...$ids, $other->id]) as $option) {
            $option->update(['sort' => $sort++]);
        }
        $other->sort = $sort;
        $other->save();
    }
}
