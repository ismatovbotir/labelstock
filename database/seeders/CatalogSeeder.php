<?php

namespace Database\Seeders;

use App\Enums\AttributeType;
use App\Enums\ShapeType;
use App\Models\Category;
use App\Models\LabelShape;
use App\Support\ShapeOutline;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Categories, their attributes (with name order) and the label shape library.
 * Texts are [uz, en, ru, zh]; a plain string means "same in every language".
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->shapes();

        $condition = [['Yangi', 'New', 'Новый', '全新'], ['Qayta tiklangan', 'Refurbished', 'Восстановленный', '翻新'], ['Ishlatilgan', 'Used', 'Б/у', '二手']];
        $scanEngine = ['2D', '2D AI'];                    // 1D dropped 2026-12-18

        $catalog = [
            [['Etiketkalar', 'Labels', 'Этикетки', '标签'], ['Etiketka', 'Label', 'Этикетка', '标签'], true, [
                // Shape first, then the size (a round shape asks for a diameter only).
                [['Shakl', 'Shape', 'Форма', '形状'], 'shape', AttributeType::Shape, null, true, null, []],
                [['O\'lcham', 'Size', 'Размер', '尺寸'], 'size', AttributeType::Size, null, true, 1, []],
                [['Ustunlar soni', 'Columns (labels across)', 'Колонки (ручьи)', '列数（横排张数）'], 'labels_across', AttributeType::Number, 'pcs', false, null, []],
                [['Oraliq (gap)', 'Gap between labels', 'Зазор между этикетками', '标签间距'], 'gap', AttributeType::Number, 'mm', false, null, []],
                [['Material', 'Material', 'Материал', '材质'], 'material', AttributeType::Select, null, true, 2, [
                    ['Termo (direct thermal)', 'Direct thermal', 'Термо (ЭКО/ТОП)', '热敏纸'],
                    ['Termotransfer', 'Thermal transfer', 'Термотрансферная', '热转印纸'],
                    ['Yarim yaltiroq qog\'oz', 'Semi-gloss paper', 'Полуглянцевая бумага', '铜版纸'],
                    ['Polipropilen (PP)', 'Polypropylene (PP)', 'Полипропилен (PP)', '聚丙烯 (PP)'],
                    ['Polietilen (PE)', 'Polyethylene (PE)', 'Полиэтилен (PE)', '聚乙烯 (PE)'],
                ]],
                ...$this->labelColor(),
                // Optional; the super admin maintains both lists under Parameters.
                [['Xomashyo ishlab chiqaruvchisi', 'Raw material producer', 'Производитель сырья', '原材料生产商'], 'material_producer', AttributeType::Select, null, false, null, [
                    ...\Database\Seeders\MaterialProducersSeeder::LABELS, \Database\Seeders\MaterialProducersSeeder::OTHER,
                ]],
                [['Kelib chiqish mamlakati', 'Country of origin', 'Страна происхождения', '原产国'], 'origin_country', AttributeType::Select, null, false, null, [
                    ['O\'zbekiston', 'Uzbekistan', 'Узбекистан', '乌兹别克斯坦'], ['Xitoy', 'China', 'Китай', '中国'],
                    ['Rossiya', 'Russia', 'Россия', '俄罗斯'], ['Turkiya', 'Turkey', 'Турция', '土耳其'],
                    ['Qozog\'iston', 'Kazakhstan', 'Казахстан', '哈萨克斯坦'], ['Germaniya', 'Germany', 'Германия', '德国'],
                    ['Finlyandiya', 'Finland', 'Финляндия', '芬兰'], ['Italiya', 'Italy', 'Италия', '意大利'],
                    ['Polsha', 'Poland', 'Польша', '波兰'], ['Janubiy Koreya', 'South Korea', 'Южная Корея', '韩国'],
                ]],
                [['Vtulka', 'Core', 'Втулка', '纸管内径'], 'core', AttributeType::Select, null, true, 3, ['1″ (25 mm)', '1.5″ (40 mm)', '3″ (76 mm)']],
                [['Yelim', 'Adhesive', 'Клей', '胶粘剂'], 'adhesive', AttributeType::Select, null, true, null, [
                    ['Doimiy', 'Permanent', 'Постоянный', '永久型'], ['Olinadigan', 'Removable', 'Съёмный', '可移除型'],
                    ['Muzlatgich uchun', 'Freezer', 'Морозостойкий', '冷冻型'], ['Kuchli yopishqoq', 'High-tack', 'Усиленный', '强粘型'],
                ]],
                [['Podlojka', 'Liner', 'Подложка', '底纸'], 'liner', AttributeType::Select, null, false, null, [
                    ['Glassin', 'Glassine', 'Глассин', '格拉辛'], 'PET', ['Kraft', 'Kraft', 'Крафт', '牛皮纸'],
                    ['CCK (bo\'rlangan kraft)', 'CCK (clay-coated kraft)', 'CCK (мелованный крафт)', 'CCK（涂布牛皮纸）'],
                    ['Podlojkasiz (linerless)', 'Linerless', 'Без подложки (linerless)', '无底纸'],
                ]],
                [['Podlojka rangi', 'Liner color', 'Цвет подложки', '底纸颜色'], 'liner_color', AttributeType::Select, null, false, null, [
                    ['Oq', 'White', 'Белый', '白色'], ['Sariq', 'Yellow', 'Жёлтый', '黄色'], ['Ko\'k', 'Blue', 'Синий', '蓝色'],
                    ['Shaffof', 'Transparent', 'Прозрачный', '透明'], ['Jigarrang (kraft)', 'Brown (kraft)', 'Коричневый (крафт)', '棕色（牛皮纸）'],
                ]],
                [['Rulondagi soni', 'Labels per roll', 'Этикеток в рулоне', '每卷张数'], 'labels_per_roll', AttributeType::Number, 'pcs', false, null, []],
                [['O\'ram', 'Winding', 'Намотка', '收卷方向'], 'winding', AttributeType::Select, null, true, null, [
                    ['Tashqariga', 'Outside (face out)', 'Наружная', '外卷'], ['Ichkariga', 'Inside (face in)', 'Внутренняя', '内卷'],
                ]],
                ...$this->rollFinishing('labels'),
            ]],
            // Sub-categories of Labels: they inherit every label field and add their own.
            [['RFID etiketkalar', 'RFID labels', 'RFID-этикетки', 'RFID 标签'], ['RFID etiketka', 'RFID label', 'RFID-этикетка', 'RFID 标签'], false, [
                [['Chastota', 'Frequency', 'Частота', '频率'], 'rfid_frequency', AttributeType::Select, null, true, 1, [
                    'UHF (860–960 MHz)', 'HF (13.56 MHz)', 'NFC (13.56 MHz)', 'LF (125 kHz)',
                ]],
                [['Chip', 'Chip', 'Чип', '芯片'], 'rfid_chip', AttributeType::Select, null, false, 2, [
                    'Impinj Monza R6', 'Impinj M730', 'Impinj M750', 'NXP UCODE 8', 'NXP UCODE 9',
                    'NXP NTAG213', 'NXP NTAG215', 'NXP MIFARE Classic 1K', 'NXP ICODE SLIX2', 'Alien Higgs 9',
                ]],
                [['Inley o\'lchami', 'Inlay size', 'Размер инлея', 'Inlay 尺寸'], 'rfid_inlay', AttributeType::Size, null, false, null, []],
                [['Xotira (EPC)', 'Memory (EPC)', 'Память (EPC)', '存储 (EPC)'], 'rfid_memory', AttributeType::Number, 'bit', false, null, []],
                [['Kodlash', 'Encoding', 'Кодирование', '编码'], 'rfid_encoding', AttributeType::Select, null, false, null, [
                    ['Kodlanmagan', 'Blank', 'Не закодированы', '未编码'], ['Kodlangan (EPC yozilgan)', 'Pre-encoded (EPC written)', 'Закодированы (EPC записан)', '已编码（已写入 EPC）'],
                ]],
            ], 'labels'],
            [['Plomba etiketkalar (VOID)', 'Security seal labels (VOID)', 'Пломбы-наклейки (VOID)', '防拆封标签 (VOID)'], ['Plomba', 'Seal label', 'Пломба', '封条标签'], false, [
                [['Plomba turi', 'Seal type', 'Тип пломбы', '封条类型'], 'seal_type', AttributeType::Select, null, true, 1, [
                    ['VOID, iz qoldiradi', 'VOID, leaves residue', 'VOID, оставляет след', 'VOID 残留型'],
                    ['VOID, iz qoldirmaydi', 'VOID, no residue', 'VOID, без следа', 'VOID 无残留型'],
                    ['Yemiriluvchan (tuxum po\'chog\'i)', 'Destructible (eggshell)', 'Разрушаемая (яичная скорлупа)', '易碎型（蛋壳纸）'],
                    ['Gologrammali', 'Holographic', 'Голографическая', '全息型'],
                ]],
                [['Naqsh', 'Pattern', 'Рисунок', '图案'], 'seal_pattern', AttributeType::Select, null, false, null, [
                    ['"VOID" yozuvi', '"VOID" text', 'Надпись «VOID»', '"VOID" 字样'], ['Shaxmat', 'Checkerboard', 'Шахматка', '棋盘格'],
                    ['"OPENED" yozuvi', '"OPENED" text', 'Надпись «OPENED»', '"OPENED" 字样'], ['Mijoz logotipi', 'Custom logo', 'Логотип заказчика', '定制标志'],
                ]],
                [['Plyonka rangi', 'Film color', 'Цвет плёнки', '膜颜色'], 'seal_color', AttributeType::Select, null, false, 2, [
                    ['Kumush', 'Silver', 'Серебро', '银色'], ['Oq', 'White', 'Белый', '白色'], ['Qizil', 'Red', 'Красный', '红色'],
                    ['Ko\'k', 'Blue', 'Синий', '蓝色'], ['Shaffof', 'Transparent', 'Прозрачный', '透明'],
                ]],
                [['Raqamlash', 'Numbering', 'Нумерация', '编号'], 'seal_numbering', AttributeType::Select, null, false, null, [
                    ['Yo\'q', 'None', 'Нет', '无'], ['Ketma-ket raqamlar', 'Sequential numbers', 'Последовательные номера', '连续编号'],
                    ['Shtrix-kod / QR', 'Barcode / QR', 'Штрихкод / QR', '条码 / 二维码'],
                ]],
            ], 'labels'],
            $this->thermalPaper(),
            [['Ribbonlar', 'Ribbons', 'Риббоны', '碳带'], ['Ribbon', 'Ribbon', 'Риббон', '碳带'], false, [
                [['Turi', 'Type', 'Тип', '类型'], 'ribbon_type', AttributeType::Select, null, true, 1, [
                    ['Mum (wax)', 'Wax', 'Воск (wax)', '蜡基'], ['Mum-smola (wax/resin)', 'Wax/Resin', 'Воск-смола (wax/resin)', '混合基'], ['Smola (resin)', 'Resin', 'Смола (resin)', '树脂基'],
                    ['Kiyim yorlig\'i uchun (wash care)', 'Wash care', 'Для текстильных бирок (wash care)', '水洗标专用'],
                ]],
                [['Kenglik', 'Width', 'Ширина', '宽度'], 'width', AttributeType::Number, 'mm', true, 2, []],
                [['Uzunlik', 'Length', 'Длина', '长度'], 'length', AttributeType::Number, 'm', true, 3, []],
                [['Bo\'yoq tomoni', 'Ink side', 'Сторона красителя', '涂层面'], 'ink_side', AttributeType::Select, null, false, null, ['OUT', 'IN']],
                [['Vtulka', 'Core', 'Втулка', '纸管内径'], 'core', AttributeType::Select, null, false, null, ['0.5″ (12.7 mm)', '1″ (25.4 mm)']],
            ]],
            [['Printerlar', 'Printers', 'Принтеры', '打印机'], ['Printer', 'Printer', 'Принтер', '打印机'], false, [
                [['Brend', 'Brand', 'Бренд', '品牌'], 'brand', AttributeType::Select, null, true, 1, ['Zebra', 'TSC', 'Godex', 'Honeywell', 'Xprinter']],
                [['Model', 'Model', 'Модель', '型号'], 'model', AttributeType::Text, null, true, 2, []],
                [['Ruxsat', 'Resolution', 'Разрешение', '分辨率'], 'dpi', AttributeType::Select, null, false, 3, [
                    // 180 dpi: Epson-type receipt printers; 203: most label and POS printers (default) (2026-12-18).
                    '180 dpi', '203 dpi', '300 dpi', '400 dpi', '600 dpi', '1200 dpi', ['Boshqa', 'Other', 'Другой', '其他'],
                ]],
                [['Bosma usuli', 'Print method', 'Способ печати', '打印方式'], 'print_method', AttributeType::Select, null, false, null, [
                    ['Termo', 'Direct thermal', 'Прямая термопечать', '热敏'], ['Termotransfer', 'Thermal transfer', 'Термотрансфер', '热转印'],
                    ['Boshqa', 'Other', 'Другой', '其他'],         // the seller types it (inkjet, laser…)
                ]],
                [['Holati', 'Condition', 'Состояние', '成色'], 'condition', AttributeType::Select, null, true, null, $condition],
            ]],
            [['TSD terminallar', 'PDAs', 'ТСД', '数据采集器'], ['TSD', 'PDA', 'ТСД', '数据采集器'], false, [
                [['Brend', 'Brand', 'Бренд', '品牌'], 'brand', AttributeType::Select, null, true, 1, ['Zebra', 'Honeywell', 'Urovo', 'Chainway', 'Newland']],
                [['Model', 'Model', 'Модель', '型号'], 'model', AttributeType::Text, null, true, 2, []],
                [['OT', 'OS', 'ОС', '操作系统'], 'os', AttributeType::Select, null, false, null, ['Android 11', 'Android 12', 'Android 13', 'Android 14']],
                [['Skaner moduli', 'Scan engine', 'Сканирующий модуль', '扫描引擎'], 'scan_engine', AttributeType::Select, null, false, null, $scanEngine],
                [['Holati', 'Condition', 'Состояние', '成色'], 'condition', AttributeType::Select, null, true, null, $condition],
            ]],
            [['Skanerlar', 'Scanners', 'Сканеры', '扫描枪'], ['Skaner', 'Scanner', 'Сканер', '扫描枪'], false, [
                [['Brend', 'Brand', 'Бренд', '品牌'], 'brand', AttributeType::Select, null, true, 1, ['Zebra', 'Honeywell', 'Datalogic', 'Newland']],
                [['Model', 'Model', 'Модель', '型号'], 'model', AttributeType::Text, null, true, 2, []],
                // Multiple choice (2026-12-18): many scanners connect several ways (USB + Bluetooth + 2.4 GHz dongle).
                [['Ulanish', 'Connection', 'Подключение', '连接方式'], 'connection', AttributeType::Multi, null, false, 3, [
                    'USB', 'Bluetooth', ['Simsiz 2.4 GHz', 'Wireless 2.4 GHz', 'Радио 2.4 GHz', '2.4 GHz 无线'], ['RS-232 (COM)', 'RS-232 (COM)', 'RS-232 (COM)', 'RS-232 (COM)'],
                ]],
                [['Skaner moduli', 'Scan engine', 'Сканирующий модуль', '扫描引擎'], 'scan_engine', AttributeType::Select, null, false, null, $scanEngine],
            ]],
            // No category word in names: the Type already says what it is ("Batareya · DT50", 2026-12-18).
            [['Aksessuarlar', 'Accessories', 'Аксессуары', '配件'], null, false, [
                [['Turi', 'Type', 'Тип', '类型'], 'type', AttributeType::Select, null, true, 1, [
                    ['Bosma kallagi', 'Printhead', 'Печатающая головка', '打印头'], ['Val (platen)', 'Platen roller', 'Прижимной вал', '胶辊'],
                    ['Batareya', 'Battery', 'Аккумулятор', '电池'], ['Zaryad stantsiyasi', 'Charging cradle', 'Зарядная подставка', '充电座'], ['Kabel', 'Cable', 'Кабель', '数据线'],
                ]],
                [['Model', 'Model', 'Модель', '型号'], 'model', AttributeType::Text, null, false, 2, []],
            ], null, ['prefix_in_name' => false]],
        ];

        foreach ($catalog as $sort => $row) {
            $this->createCategory($row, $sort);
        }

        // Spec fields for ribbons, printers, PDAs, scanners and accessories (same code updates older databases).
        app(CategorySpecsSeeder::class)->run();
        app(CoreMaterialSeeder::class)->run();
        app(SupplyFormSeeder::class)->run();
        app(FieldDefaultsSeeder::class)->run();
        app(MaterialProducersSeeder::class)->run();
        app(ItemRolesSeeder::class)->run();
        app(CategoryLinksSeeder::class)->run();
    }

    /**
     * Thermal paper (no adhesive): receipt rolls, price-tag stock, tickets; 40–200 g/m², white or colored.
     * Surplus stock like labels (stock mode, free).
     */
    protected function thermalPaper(): array
    {
        $colors = [
            ['Oq', 'White', 'Белый', '白色'], ['Sariq', 'Yellow', 'Жёлтый', '黄色'], ['Pushti', 'Pink', 'Розовый', '粉色'],
            ['Ko\'k', 'Blue', 'Синий', '蓝色'], ['Yashil', 'Green', 'Зелёный', '绿色'], ['To\'q sariq', 'Orange', 'Оранжевый', '橙色'],
        ];

        return [self::THERMAL_PAPER_NAME, ['Termo qog\'oz', 'Thermal paper', 'Термобумага', '热敏纸'], false, [
            [['Vazifasi', 'Purpose', 'Назначение', '用途'], 'paper_purpose', AttributeType::Select, null, true, 1, [
                ['Kassa cheki', 'Receipt', 'Кассовая лента', '收银小票'],
                ['Narx yorlig\'i', 'Price tag', 'Ценник', '价签'],
                ['Chipta / navbat', 'Ticket / queue', 'Билет / талон', '票据 / 排队'],
                $this->hangTag(),
            ]],
            [['Kenglik', 'Width', 'Ширина', '宽度'], 'paper_width', AttributeType::Number, 'mm', true, 2, []],
            [['Uzunlik', 'Length', 'Длина', '长度'], 'paper_length', AttributeType::Number, 'm', false, 3, []],
            [['Zichlik', 'Density', 'Плотность', '克重'], 'paper_density', AttributeType::Number, 'g/m²', true, 4, []],
            [['Rangi', 'Color', 'Цвет', '颜色'], 'paper_color', AttributeType::Select, null, true, 5, $colors],
            [['Qoplama', 'Coating', 'Покрытие', '涂层'], 'paper_coating', AttributeType::Select, null, false, null, [
                ['Oddiy (ECO)', 'Standard (ECO)', 'Обычная (ЭКО)', '普通 (ECO)'],
                ['Himoyalangan (TOP)', 'Top-coated (TOP)', 'С защитным слоем (ТОП)', '三防 (TOP)'],
            ]],
            [['Tashqi diametr', 'Outer diameter', 'Внешний диаметр', '外径'], 'paper_diameter', AttributeType::Number, 'mm', false, null, []],
            [['Vtulka', 'Core', 'Втулка', '纸管内径'], 'paper_core', AttributeType::Select, null, false, null, [
                '12 mm', '18 mm', '1″ (25 mm)', '3″ (76 mm)',
                ['Vtulkasiz', 'Coreless', 'Без втулки', '无芯'],
            ]],
            // Optional; Chinese producers first (MaterialProducersSeeder keeps the order; "Other" = typed name).
            [['Ishlab chiqaruvchi', 'Paper producer', 'Производитель бумаги', '纸张生产商'], 'paper_producer', AttributeType::Select, null, false, null,
                [...\Database\Seeders\MaterialProducersSeeder::PAPER, \Database\Seeders\MaterialProducersSeeder::OTHER]],
            [['Kelib chiqish mamlakati', 'Country of origin', 'Страна происхождения', '原产国'], 'paper_origin', AttributeType::Select, null, false, null, [
                ['O\'zbekiston', 'Uzbekistan', 'Узбекистан', '乌兹别克斯坦'], ['Xitoy', 'China', 'Китай', '中国'],
                ['Rossiya', 'Russia', 'Россия', '俄罗斯'], ['Turkiya', 'Turkey', 'Турция', '土耳其'],
                ['Germaniya', 'Germany', 'Германия', '德国'], ['Yaponiya', 'Japan', 'Япония', '日本'],
                ['Janubiy Koreya', 'South Korea', 'Южная Корея', '韩国'],
            ]],
            ...$this->rollFinishing('thermal-paper'),
        ], null, ['slug' => 'thermal-paper', 'sale_mode' => 'stock', 'requires_subscription' => false]];
    }

    /** One catalog row: [name, listing prefix, primary, attributes, parent slug?, overrides?]. */
    protected function createCategory(array $row, int $sort): Category
    {
        [$name, $prefix, $primary, $attributes] = $row;
        $category = new Category([
            'slug' => Str::slug($name[1]), 'is_primary' => $primary, 'sale_mode' => $primary ? 'stock' : 'sale', 'requires_subscription' => ! $primary, 'sort' => $sort,
            'parent_id' => isset($row[4]) ? Category::where('slug', $row[4])->value('id') : null,
            ...($row[5] ?? []),
        ]);
        $category->setTranslations('name', $this->tr($name));
        if ($prefix) {
            $category->setTranslations('listing_prefix', $this->tr($prefix));
        }
        $category->save();

        foreach ($attributes as $i => $row) {
            $this->createAttribute($category, $row, $i);
        }

        return $category;
    }

    public const THERMAL_PAPER_NAME = ['Termo qog\'oz va birkalar', 'Thermal paper and tags', 'Термобумага и бирки', '热敏纸和吊牌'];

    protected function hangTag(): array
    {
        return ['Osma yorliq (birka)', 'Hang tag', 'Бирка (навесной ярлык)', '吊牌'];
    }

    /**
     * Black mark, notches, hole and perforation on a roll. An empty select means "none"; a chosen black mark
     * or notch requires its step and height, a hole its diameter (App\Support\DependentFields).
     */
    /** Face colour of the label: white, transparent, or coloured with a picked colour / Pantone number. */
    protected function labelColor(): array
    {
        return [
            [['Etiketka rangi', 'Label color', 'Цвет этикетки', '标签颜色'], 'label_color', AttributeType::Select, null, true, null, [
                ['Oq', 'White', 'Белый', '白色'], ['Shaffof', 'Transparent', 'Прозрачный', '透明'], ['Rangli', 'Colored', 'Цветной', '彩色'],
            ]],
            [['Rang kodi (Pantone)', 'Color code (Pantone)', 'Код цвета (Pantone)', '颜色代码 (Pantone)'], 'label_color_code', AttributeType::Text, null, false, null, [], false],
        ];
    }

    protected function rollFinishing(string $category): array
    {
        $mm = fn (array $name, string $code, bool $filterable = false) => [$name, $code, AttributeType::Number, 'mm', false, null, [], $filterable];
        $rows = [
            [['Qora belgi', 'Black mark', 'Чёрная метка', '黑标'], 'black_mark', AttributeType::Select, null, false, null, [
                ['Orqa tomonda', 'On the back', 'С обратной стороны', '背面'],
                ['Old tomonda', 'On the front', 'С лицевой стороны', '正面'],
            ]],
            $mm(['Qora belgi qadami', 'Black mark step', 'Шаг чёрной метки', '黑标间距'], 'mark_pitch', true),
            $mm(['Qora belgi balandligi', 'Black mark height', 'Высота чёрной метки', '黑标高度'], 'mark_height'),
        ];
        if ($category === 'thermal-paper') {
            $rows = [...$rows,
                // Where the notch is: one edge, both edges or the middle of the paper (2026-12-18: center added).
                [['Kesik (notch)', 'Notch', 'Вырубка (насечка)', '缺口'], 'notch', AttributeType::Select, null, false, null, [
                    ['Bir tomonda', 'One side', 'С одной стороны', '单侧'], ['Ikki tomonda', 'Both sides', 'С двух сторон', '双侧'],
                    ['Markazda', 'Center', 'По центру', '中间'],
                ]],
                $mm(['Kesik qadami', 'Notch step', 'Шаг вырубки', '缺口间距'], 'notch_pitch', true),
                // Height: along the paper; width: across it (how deep a side notch goes, how wide a center one is).
                $mm(['Kesik balandligi', 'Notch height', 'Высота вырубки', '缺口高度'], 'notch_height'),
                $mm(['Kesik eni', 'Notch width', 'Ширина вырубки', '缺口宽度'], 'notch_width'),
                [['Teshik', 'Hole', 'Отверстие', '孔'], 'hole', AttributeType::Select, null, false, null, [
                    ['Dumaloq teshik', 'Round hole', 'Круглое отверстие', '圆孔'], ['Cho\'ziq teshik', 'Slot hole', 'Продолговатое отверстие', '长孔'],
                ]],
                $mm(['Teshik diametri', 'Hole diameter', 'Диаметр отверстия', '孔径'], 'hole_diameter'),
            ];
        }
        $rows[] = [['Perforatsiya (nuqtali kesik)', 'Perforation (dotted cut)', 'Перфорация (просечка)', '打孔线（虚线切）'], 'perforation', AttributeType::Select, null, false, null, [
            ['Ha', 'Yes', 'Да', '有'], ["Yo'q", 'No', 'Нет', '无'],
        ]];

        return $rows;
    }

    /** One attribute row: [name, code, type, unit, required, name order, options]. */
    protected function createAttribute(Category $category, array $row, int $i): void
    {
        [$attrName, $code, $type, $unit, $required, $nameOrder, $options] = $row;
        $attribute = $category->attributes()->make([
            'code' => $code, 'type' => $type, 'unit' => $unit,
            'is_required' => $required, 'is_filterable' => $row[7] ?? true,
            'in_name' => $nameOrder !== null, 'name_order' => $nameOrder, 'sort' => $i,
        ]);
        $attribute->setTranslations('name', $this->tr($attrName))->save();

        foreach ($options as $j => $value) {
            $attribute->options()->make(['sort' => $j])->setTranslations('value', $this->tr($value))->save();
        }
    }

    /** The shape library: forms only. Size, labels across and gap are set on each listing. */
    private function shapes(): void
    {
        // Custom die-cuts are outlines (points in mm with optional corner radius, round holes) drawn
        // in their box and stretched to each listing's size. They open in the visual shape editor.
        $jewelry = fn (array $name, array $points, float $w, float $h, array $holes = []) => [ShapeType::Custom, $name, null, ShapeOutline::make($points, $holes), $w, $h];

        $shapes = [
            [ShapeType::Square, ['Kvadrat', 'Square', 'Квадрат', '正方形'], null, null, null, null],
            [ShapeType::Circle, ['Doira', 'Round', 'Круг', '圆形'], null, null, null, null],
            [ShapeType::Oval, ['Oval', 'Oval', 'Овал', '椭圆形'], null, null, null, null],
            [ShapeType::Rectangle, ['To\'rtburchak', 'Rectangle', 'Прямоугольник', '矩形'], null, null, null, null],
            // Most roll labels have slightly rounded corners (2 mm), so this is a shape of its own.
            [ShapeType::Rounded, ['Yumaloq burchakli to\'rtburchak', 'Rounded rectangle', 'Прямоугольник со скруглёнными углами', '圆角矩形'], 2, null, null, null],

            // Jewelry labels: two printable pads joined by a thin strip that folds around a ring or chain.
            $jewelry(['Zargarlik: shtanga', 'Jewelry: barbell', 'Ювелирная: гантель', '珠宝标签：哑铃形'],
                [[0, 0], [22, 0], [22, 5], [36, 5], [36, 0], [58, 0], [58, 13], [36, 13], [36, 8], [22, 8], [22, 13], [0, 13]], 58, 13),
            $jewelry(['Zargarlik: yumaloq shtanga', 'Jewelry: rounded barbell (dogbone)', 'Ювелирная: гантель со скруглением', '珠宝标签：圆角哑铃形'],
                [[0, 0, 2], [22, 0, 2], [22, 5], [36, 5], [36, 0, 2], [58, 0, 2], [58, 13, 2], [36, 13, 2], [36, 8], [22, 8], [22, 13, 2], [0, 13, 2]], 58, 13),
            $jewelry(['Zargarlik: kapalak', 'Jewelry: butterfly', 'Ювелирная: бабочка', '珠宝标签：蝴蝶形'],
                [[0, 0], [25, 0], [31, 5], [35, 5], [41, 0], [66, 0], [66, 13], [41, 13], [35, 8], [31, 8], [25, 13], [0, 13]], 66, 13),
            // Two 30×12 labels stacked, folding along the long edge (notches); a pointed tail
            // runs sideways from the middle of the lower label's short side.
            $jewelry(['Zargarlik: dumli yorliq (gorizontal)', 'Jewelry: rat tail (horizontal)', 'Ювелирная: с хвостиком (горизонтальная)', '珠宝标签：鼠尾形（横向）'],
                [[45, 0, 1.5], [75, 0, 1.5], [75, 11], [74, 12], [75, 13], [75, 24, 1.5], [45, 24, 1.5], [45, 19.75], [43, 19], [3, 19], [0, 18], [3, 17], [43, 17], [45, 16.25], [45, 13], [46, 12], [45, 11]], 75, 24),
            // Two 22×13 labels end to end, folding at the notches; the tail runs on in line from the middle of the left end.
            // All jewelry labels are drawn lying horizontally.
            $jewelry(['Zargarlik: dumli yorliq (vertikal)', 'Jewelry: rat tail (vertical)', 'Ювелирная: с хвостиком (вертикальная)', '珠宝标签：鼠尾形（竖向）'],
                [[0, 7.75], [0, 5.25], [34, 5.25], [36, 4.5], [36, 0, 1.5], [57, 0], [58, 1], [59, 0], [80, 0, 1.5], [80, 13, 1.5], [59, 13], [58, 12], [57, 13], [36, 13, 1.5], [36, 8.5], [34, 7.75]], 80, 13),
            $jewelry(['Zargarlik: teshikli osma yorliq', 'Jewelry: hang tag with hole', 'Ювелирная: бирка с отверстием', '珠宝标签：带孔吊牌'],
                [[8, 0], [40, 0], [40, 24], [8, 24], [0, 12]], 40, 24, [[8, 12, 4]]),
        ];

        foreach ($shapes as $i => [$type, $name, $radius, $outline, $boxW, $boxH]) {
            $shape = new LabelShape([
                'slug' => Str::slug($name[1]), 'type' => $type, 'corner_radius_mm' => $radius,
                'outline' => $outline, 'svg_path' => $outline ? ShapeOutline::toPath($outline) : null,
                'width_mm' => $boxW, 'height_mm' => $boxH, 'sort' => $i,
            ]);
            $shape->setTranslations('name', $this->tr($name))->save();
        }
    }

    /** @return array<string, string> */
    protected function tr(string|array $text): array
    {
        $locales = array_keys(config('labelstock.locales')); // uz, en, ru, zh

        return is_string($text) ? [$locales[0] => $text] : array_combine($locales, $text);
    }
}
