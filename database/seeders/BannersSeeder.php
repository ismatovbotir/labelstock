<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AttributeOption;
use App\Models\Banner;
use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * The starting home page banners (decided 2026-12-17): 1 · promo "List surplus labels for free" → /sell,
 * 2 · Zebra printers, 3 · Godex printers (brand banners: the Printers catalog filtered by the brand). Seeded only into an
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

        $this->make(1, ['kind' => 'promo', 'theme' => 'accent', 'url' => '/sell'],
            ['Ortiqcha etiketkalarni bepul joylang', 'List surplus labels for free', 'Размещайте излишки этикеток бесплатно', '免费发布剩余标签'],
            ["Parolsiz, bir necha daqiqada: o'lcham, miqdor va narx.", 'No password, a few minutes: size, quantity and price.',
                'Без пароля, за пару минут: размер, количество и цена.', '无需密码，几分钟搞定：尺寸、数量和价格。'],
            ['Stockni joylash', 'List your stock', 'Разместить Stock', '发布 Stock']);

        $this->brand(2, 'Zebra', 'ink',
            ['Zebra printerlari', 'Zebra printers', 'Принтеры Zebra', 'Zebra 打印机'],
            ["Stol, sanoat va mobil etiketka printerlari: termo va termotransfer.", 'Desktop, industrial and mobile label printers: direct thermal and thermal transfer.',
                'Настольные, промышленные и мобильные принтеры этикеток: термо и термотрансфер.', '桌面、工业和移动标签打印机：热敏和热转印。']);

        $this->brand(3, 'Godex', 'blue',
            ['Godex printerlari', 'Godex printers', 'Принтеры Godex', 'Godex 打印机'],
            ["Ishonchli va arzon etiketka printerlari: Stock, savdo va ishlab chiqarish uchun.", 'Reliable, affordable label printers for stock rooms, retail and production.',
                'Надёжные и доступные принтеры этикеток для Stock, торговли и производства.', '可靠实惠的标签打印机，适用于 Stock、零售和生产。']);
    }

    /** A brand banner for a printer brand; skipped if the catalog has no such option. */
    private function brand(int $sort, string $name, string $theme, array $title, array $text): void
    {
        $printers = Category::where('slug', 'printers')->whereNull('parent_id')->first();
        $option = $printers ? AttributeOption::where('value', $name)
            ->whereHas('attribute', fn ($q) => $q->where('category_id', $printers->id)->where('code', 'brand'))->first() : null;
        if ($option) {
            $this->make($sort, ['kind' => 'brand', 'theme' => $theme, 'brand_option_id' => $option->id], $title, $text,
                ["Printerlarni ko'rish", 'See printers', 'Смотреть принтеры', '查看打印机']);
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
