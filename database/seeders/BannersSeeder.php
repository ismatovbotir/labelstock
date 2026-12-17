<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AttributeOption;
use App\Models\Banner;
use Illuminate\Database\Seeder;

/**
 * The starting hero slides after the built-in first slide (decided 2026-12-17): Zebra, then Godex. Brand banners open every
 * product of the brand in every category (/catalog?brand=Zebra: printers, terminals, scanners, ribbons, accessories). Seeded only into an
 * empty banners table, so the super admin's own changes are never overwritten. Brand logos are uploaded in the admin;
 * until then the banner shows the brand's initials.
 */
class BannersSeeder extends Seeder
{
    public function run(): void
    {
        if (Banner::exists()) {
            return;
        }

        $this->brand(1, 'Zebra', 'ink',
            ['Zebra', 'Zebra', 'Zebra', 'Zebra'],
            ["Printerlar, TSD terminallar, skanerlar, ribbonlar va aksessuarlar: barcha Zebra mahsulotlari bir joyda.",
                'Printers, mobile computers, scanners, ribbons and accessories: every Zebra product in one place.',
                'Принтеры, ТСД, сканеры, риббоны и аксессуары: все товары Zebra в одном месте.',
                '打印机、数据采集终端、扫描枪、碳带和配件：所有 Zebra 产品尽在一处。'],
            ['Barcha Zebra mahsulotlari', 'All Zebra products', 'Все товары Zebra', '全部 Zebra 产品']);

        $this->brand(2, 'Godex', 'blue',
            ['Godex', 'Godex', 'Godex', 'Godex'],
            ["Ishonchli va arzon etiketka printerlari va ularning aksessuarlari: Stock, savdo va ishlab chiqarish uchun.",
                'Reliable, affordable label printers and their accessories for stock rooms, retail and production.',
                'Надёжные и доступные принтеры этикеток и аксессуары для Stock, торговли и производства.',
                '可靠实惠的标签打印机及配件，适用于 Stock、零售和生产。'],
            ['Barcha Godex mahsulotlari', 'All Godex products', 'Все товары Godex', '全部 Godex 产品']);
    }

    /** A brand banner (it opens every product of the brand, all categories); skipped if no category lists the brand. */
    private function brand(int $sort, string $name, string $theme, array $title, array $text, array $button): void
    {
        $option = AttributeOption::where('value', $name)
            ->whereHas('attribute', fn ($q) => $q->whereIn('code', Banner::BRAND_CODES))->orderBy('id')->first();
        if ($option) {
            $this->make($sort, ['kind' => 'brand', 'theme' => $theme, 'brand_option_id' => $option->id], $title, $text, $button);
        }
    }

    /** @param list<string> $title @param list<string> $text @param list<string> $button uz, en, ru, zh */
    private function make(int $sort, array $attrs, array $title, array $text, array $button): void
    {
        $locales = array_keys(config('labelstock.locales'));
        $banner = new Banner($attrs + ['placement' => 'home', 'design' => 'template', 'sort' => $sort, 'is_active' => true]);
        $banner->setTranslations('title', array_combine($locales, $title))
            ->setTranslations('text', array_combine($locales, $text))
            ->setTranslations('button', array_combine($locales, $button))
            ->save();
    }
}
