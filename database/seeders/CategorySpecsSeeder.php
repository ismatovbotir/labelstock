<?php

namespace Database\Seeders;

use App\Enums\AttributeType;
use App\Models\Attribute;
use App\Models\Category;

/**
 * Spec fields for ribbons, printers, PDAs, scanners and accessories, following how manufacturers specify them
 * (structured selects and numbers, so buyers can filter and compare). Adds missing fields and missing options
 * (matched by English name); fields and options the super admin already has are left alone. Safe to run again.
 * Fresh installs run it at the end of CatalogSeeder.
 *   php artisan db:seed --class=CategorySpecsSeeder
 */
class CategorySpecsSeeder extends CatalogSeeder
{
    public function run(): void
    {
        foreach ($this->specs() as $slug => $spec) {
            $category = Category::whereNull('parent_id')->where('slug', $slug)->first();
            if (! $category) {
                continue;
            }
            $sort = (int) $category->attributes()->max('sort');
            foreach ($spec['fields'] as $row) {
                if (! $category->attributes()->where('code', $row[1])->exists()) {
                    $this->createAttribute($category, $row, ++$sort);
                }
            }
            // Fields the system now knows by itself: drop them (and their values) from older databases.
            foreach ($spec['drop'] ?? [] as $code) {
                $category->attributes()->where('code', $code)->get()->each->delete();
            }
            foreach ($spec['options'] ?? [] as $code => $options) {
                $attribute = $category->attributes()->where('code', $code)->first();
                if ($attribute) {
                    $this->addMissingOptions($attribute, $options);
                }
            }
            foreach ($spec['order'] ?? [] as $code => $names) {
                $attribute = $category->attributes()->where('code', $code)->with('options')->first();
                foreach ($attribute?->options ?? [] as $o) {
                    $pos = array_search((string) $o->t('value', 'en'), $names, true);
                    $o->update(['sort' => $pos === false ? count($names) + (int) $o->sort : $pos + 1]);
                }
            }
            // Options no longer offered: removed with the values that used them (by English name).
            foreach ($spec['retype'] ?? [] as $code => $type) {
                // Same storage (one value row per chosen option), so a single choice becomes multiple choice as it is.
                foreach ($category->attributes()->where('code', $code)->get() as $attribute) {
                    $default = $attribute->default_value;
                    $attribute->type = $type;
                    $attribute->default_value = $type === AttributeType::Multi && $default !== null && ! is_array($default) ? [(int) $default] : $default;
                    $attribute->save();
                }
            }
            foreach ($spec['drop_options'] ?? [] as $code => $names) {
                $attribute = $category->attributes()->where('code', $code)->with('options')->first();
                $attribute?->options->filter(fn ($o) => in_array(mb_strtolower((string) $o->t('value', 'en')), array_map('mb_strtolower', $names), true))
                    ->each(function ($o) {
                        \App\Models\ListingAttributeValue::where('attribute_option_id', $o->id)->delete();
                        $o->delete();
                    });
            }
        }
    }

    private function addMissingOptions(Attribute $attribute, array $options): void
    {
        $known = $attribute->options->map(fn ($o) => mb_strtolower((string) $o->t('value', 'en')))->all();
        $sort = (int) $attribute->options->max('sort');
        foreach ($options as $value) {
            $en = is_array($value) ? $value[1] : $value;
            if (! in_array(mb_strtolower($en), $known, true)) {
                $attribute->options()->make(['sort' => ++$sort])->setTranslations('value', $this->tr($value))->save();
            }
        }
    }

    /** Per category: new fields [name, code, type, unit, required, name order, options, filterable?] and extra options. */
    private function specs(): array
    {
        $yesNo = [['Ha', 'Yes', 'Да', '是'], ['Yo\'q', 'No', 'Нет', '否']];
        // RFID reader (2026-12-18): UHF reads the RFID labels sold here (inventory, retail, logistics, metres away);
        // HF covers ISO 15693 / NFC tags at a few cm (library, access, pharma). Names match the RFID labels' frequencies.
        $rfidReader = [['Yo\'q', 'No', 'Нет', '无'], 'UHF (860–960 MHz)', 'HF (13.56 MHz)'];
        $condition = [['Yangi', 'New', 'Новый', '全新'], ['Qayta tiklangan', 'Refurbished', 'Восстановленный', '翻新'], ['Ishlatilgan', 'Used', 'Б/у', '二手']];
        $other = ['Boshqa', 'Other', 'Другой', '其他'];

        return [
            'ribbons' => [
                // Which media a ribbon prints on follows from its type (App\Support\RibbonKnowledge), so it isn't asked.
                // Max print speed only matters on packaging-line printers and sellers rarely know it.
                // Compatible printers (free text) was dropped too (2026-12-18): the owner doesn't need it.
                'drop' => ['ribbon_media', 'ribbon_speed', 'compatible_printers'],
                // Textile care labels (nylon taffeta, satin) need their own wash-resistant ribbons.
                'options' => ['ribbon_type' => [['Kiyim yorlig\'i uchun (wash care)', 'Wash care', 'Для текстильных бирок (wash care)', '水洗标专用']]],
                'fields' => [
                    [['Rangi', 'Color', 'Цвет', '颜色'], 'ribbon_color', AttributeType::Select, null, false, 4, [
                        ['Qora', 'Black', 'Чёрный', '黑色'], ['Oq', 'White', 'Белый', '白色'], ['Qizil', 'Red', 'Красный', '红色'],
                        ['Ko\'k', 'Blue', 'Синий', '蓝色'], ['Yashil', 'Green', 'Зелёный', '绿色'], ['Oltin', 'Gold', 'Золотой', '金色'],
                        ['Kumush', 'Silver', 'Серебряный', '银色'],
                    ]],
                    [['Brend', 'Brand', 'Бренд', '品牌'], 'ribbon_brand', AttributeType::Select, null, false, null, [
                        'Armor (Inkanto)', 'DNP', 'Ricoh', 'Zebra', 'TSC', 'Honeywell', 'Sony', $other,
                    ]],
                    [['Vtulka kesigi', 'Core notch', 'Вырез на втулке', '纸管缺口'], 'core_notch', AttributeType::Select, null, false, null, [
                        ['Kesiksiz', 'No notch', 'Без выреза', '无缺口'], ['Bir tomonda', 'One side', 'С одной стороны', '单侧'], ['Ikki tomonda', 'Both sides', 'С двух сторон', '双侧'],
                    ]],
                    [['Vtulka eni', 'Core width', 'Ширина втулки', '纸管宽度'], 'core_width', AttributeType::Number, 'mm', false, null, []],
                    // Flat-head label printers and near-edge packaging-line printers need different ribbons. New forms start at Flat head.
                    [['Print bosh turi', 'Printhead type', 'Тип печатающей головки', '打印头类型'], 'printhead_type', AttributeType::Select, null, false, null, [
                        ['Tekis bosh (flat head)', 'Flat head', 'Плоская (flat head)', '平压式 (flat head)'],
                        ['Chetki bosh (near edge)', 'Near edge', 'Торцевая (near edge)', '近边缘式 (near edge)'],
                    ]],
                ],
            ],
            'printers' => [
                'fields' => [
                    [['Printer turi', 'Printer class', 'Класс принтера', '打印机类型'], 'printer_class', AttributeType::Select, null, false, null, [
                        ['Stol usti (etiketka)', 'Desktop label', 'Настольный (этикетки)', '桌面标签机'], ['Sanoat (etiketka)', 'Industrial label', 'Промышленный (этикетки)', '工业标签机'],
                        ['Mobil', 'Mobile', 'Мобильный', '便携式'], ['Kassa cheki (POS)', 'Receipt (POS)', 'Чековый (POS)', '小票打印机 (POS)'],
                        $other,
                    ]],
                    [['Maks. bosma eni', 'Max print width', 'Макс. ширина печати', '最大打印宽度'], 'max_print_width', AttributeType::Number, 'mm', false, null, []],
                    [['Bosma tezligi', 'Print speed', 'Скорость печати', '打印速度'], 'print_speed', AttributeType::Number, 'mm/s', false, null, []],
                    [['Interfeyslar', 'Interfaces', 'Интерфейсы', '接口'], 'interfaces', AttributeType::Multi, null, false, null, [
                        'USB', ['Ethernet (LAN)', 'Ethernet (LAN)', 'Ethernet (LAN)', '以太网 (LAN)'], 'Wi-Fi', 'Bluetooth', ['RS-232 (Serial)', 'RS-232 (Serial)', 'RS-232 (COM)', 'RS-232 串口'],
                        ['Parallel (LPT)', 'Parallel (LPT)', 'Параллельный (LPT)', '并口 (LPT)'], ['USB Host', 'USB host', 'USB Host', 'USB 主机'],
                    ]],
                    [['Material bilan ishlash', 'Media handling', 'Работа с материалом', '介质处理'], 'media_handling', AttributeType::Multi, null, false, null, [
                        ['Yirtish', 'Tear-off', 'Отрыв', '撕纸'], ['Kesgich (cutter)', 'Cutter', 'Резак (cutter)', '切刀'],
                        ['Ajratgich (peeler)', 'Peeler / dispenser', 'Отделитель (peeler)', '剥离器'], ['Qayta o\'rash', 'Rewinder', 'Перемотчик', '回卷器'],
                        ['Podlojkasiz (linerless)', 'Linerless', 'Без подложки (linerless)', '无底纸'],
                    ]],
                    [['Maks. rulon diametri', 'Max roll diameter', 'Макс. диаметр рулона', '最大卷径'], 'max_roll_diameter', AttributeType::Number, 'mm', false, null, []],
                    [['Maks. ribbon uzunligi', 'Max ribbon length', 'Макс. длина риббона', '最大碳带长度'], 'max_ribbon_length', AttributeType::Number, 'm', false, null, []],
                    // Optional (2026-12-18): the ribbon core the printer takes; same names as the ribbon category's core.
                    [['Ribbon vtulkasi', 'Ribbon core', 'Втулка риббона', '碳带纸管'], 'printer_ribbon_core', AttributeType::Select, null, false, null, ['0.5″ (12.7 mm)', '1″ (25.4 mm)']],
                ],
                'options' => ['brand' => ['Citizen', 'Sato', 'Bixolon', 'Argox', 'Epson', $other], 'print_method' => [$other], 'printer_class' => [$other],
                    'dpi' => ['180 dpi', '400 dpi', '1200 dpi', $other]],
                // Options shown in this order (by English name); the rest keep their place after them.
                'order' => ['dpi' => ['180 dpi', '203 dpi', '300 dpi', '400 dpi', '600 dpi', '1200 dpi', 'Other']],
            ],
            'pdas' => [
                'fields' => [
                    [['Korpus turi', 'Form factor', 'Форм-фактор', '外形'], 'form_factor', AttributeType::Select, null, false, null, [
                        ['Sensorli', 'Touch handheld', 'Сенсорный', '全触屏'], ['Klaviaturali', 'Handheld with keypad', 'С клавиатурой', '带键盘'],
                        ['Pistolet dastali', 'Pistol grip', 'С пистолетной рукоятью', '枪柄式'], ['Taqiladigan', 'Wearable', 'Носимый', '穿戴式'],
                        ['Planshet', 'Rugged tablet', 'Защищённый планшет', '加固平板'],
                    ]],
                    [['Ekran', 'Screen size', 'Экран', '屏幕尺寸'], 'screen_size', AttributeType::Number, 'in', false, null, []],
                    [['Operativ xotira', 'RAM', 'Оперативная память', '运行内存'], 'ram', AttributeType::Select, null, false, null, ['2 GB', '3 GB', '4 GB', '6 GB', '8 GB']],
                    [['Doimiy xotira', 'Storage', 'Встроенная память', '存储'], 'storage', AttributeType::Select, null, false, null, ['16 GB', '32 GB', '64 GB', '128 GB']],
                    [['Aloqa', 'Connectivity', 'Связь', '通信'], 'pda_connectivity', AttributeType::Multi, null, false, null, [
                        'Wi-Fi', '4G LTE', '5G', 'Bluetooth', 'NFC', 'GPS',
                    ]],
                    [['Himoya (IP)', 'Ingress protection (IP)', 'Защита (IP)', '防护等级 (IP)'], 'ip_rating', AttributeType::Select, null, false, null, ['IP54', 'IP65', 'IP67', 'IP68']],
                    [['Batareya', 'Battery', 'Аккумулятор', '电池'], 'battery', AttributeType::Number, 'mAh', false, null, []],
                    [['RFID o\'quvchi', 'RFID reader', 'RFID-считыватель', 'RFID 读写器'], 'rfid_reader', AttributeType::Select, null, false, null, $rfidReader],
                    // Dimensioning (2026-12-18): a 3D (ToF) camera measures a parcel's L × W × H and volume.
                    [['Hajm o\'lchash (dimensioning)', 'Dimensioning (volume)', 'Измерение габаритов и объёма', '体积测量'], 'dimensioning', AttributeType::Select, null, false, null, $yesNo],
                ],
                'options' => [
                    'brand' => ['Datalogic', 'Point Mobile', 'Sunmi', $other],
                    'os' => ['Android 10', 'Android 15', ['Windows CE / Mobile', 'Windows CE / Mobile', 'Windows CE / Mobile', 'Windows CE / Mobile']],
                    'scan_engine' => ['2D AI'],
                ],
                'drop_options' => ['scan_engine' => ['1D']],
            ],
            'scanners' => [
                'fields' => [
                    [['Skaner turi', 'Scanner type', 'Тип сканера', '扫描器类型'], 'scanner_type', AttributeType::Select, null, false, null, [
                        ['Qo\'lda ushlanadigan', 'Handheld', 'Ручной', '手持式'], ['Stol usti (hands-free)', 'Presentation (hands-free)', 'Настольный (hands-free)', '桌面式'],
                        ['Statsionar (o\'rnatiladigan)', 'Fixed mount', 'Стационарный (встраиваемый)', '固定式'], ['Taqiladigan (uzuk)', 'Wearable (ring)', 'Носимый (кольцо)', '指环式'],
                    ]],
                    [['Himoya (IP)', 'Ingress protection (IP)', 'Защита (IP)', '防护等级 (IP)'], 'ip_rating', AttributeType::Select, null, false, null, ['IP42', 'IP52', 'IP54', 'IP65', 'IP67']],
                    [['Taglik bilan', 'Stand included', 'Подставка в комплекте', '含支架'], 'stand_included', AttributeType::Select, null, false, null, $yesNo],
                    [['RFID o\'quvchi', 'RFID reader', 'RFID-считыватель', 'RFID 读写器'], 'rfid_reader', AttributeType::Select, null, false, null, $rfidReader],
                    [['Holati', 'Condition', 'Состояние', '成色'], 'condition', AttributeType::Select, null, false, null, $condition],
                ],
                'options' => ['brand' => ['Mindeo', 'Urovo', $other], 'scan_engine' => ['2D AI'], 'connection' => [['RS-232 (COM)', 'RS-232 (COM)', 'RS-232 (COM)', 'RS-232 (COM)']]],
                // Connection is multiple choice (2026-12-18): USB / Bluetooth / 2.4 GHz / RS-232 together.
                'retype' => ['connection' => AttributeType::Multi],
                // Scan engine (2026-12-18): 2D (default) or 2D AI; 1D is no longer offered.
                'drop_options' => ['scan_engine' => ['1D']],
            ],
            'accessories' => [
                'fields' => [
                    [['Brend', 'Brand', 'Бренд', '品牌'], 'acc_brand', AttributeType::Select, null, false, null, [
                        'Zebra', 'TSC', 'Honeywell', 'Godex', 'Datalogic', 'Urovo', $other,
                    ]],
                    [['Original yoki mos', 'Original or compatible', 'Оригинал или аналог', '原装或兼容'], 'oem', AttributeType::Select, null, false, null, [
                        ['Original (OEM)', 'Original (OEM)', 'Оригинал (OEM)', '原装 (OEM)'], ['Mos (analog)', 'Compatible', 'Совместимый (аналог)', '兼容'],
                    ]],
                    [['Artikul (part number)', 'Part number', 'Артикул (part number)', '料号'], 'part_number', AttributeType::Text, null, false, null, []],
                    [['Holati', 'Condition', 'Состояние', '成色'], 'condition', AttributeType::Select, null, false, null, $condition],
                    // 2026-12-18: "Compatible with" replaced by the model (in the name) and a short description (not filtered).
                    [['Model', 'Model', 'Модель', '型号'], 'model', AttributeType::Text, null, false, 2, []],
                    [['Tavsif', 'Description', 'Описание', '描述'], 'description', AttributeType::Text, null, false, null, [], false],
                ],
                'drop' => ['compatible_with'],
                'options' => ['type' => [
                    ['Kesgich moduli', 'Cutter module', 'Модуль резака', '切刀模块'], ['Ajratgich moduli', 'Peeler module', 'Модуль отделителя', '剥离模块'],
                    ['Quvvat bloki', 'Power supply', 'Блок питания', '电源适配器'], ['G\'ilof / qopqoq', 'Case / holster', 'Чехол / кобура', '保护套'],
                    // 2026-12-18: stand-alone devices next to the printer.
                    ['Etiketka o\'ragich (rewinder)', 'Label rewinder', 'Перемотчик этикеток', '标签回卷器'],
                    ['Etiketka dispenseri', 'Label dispenser', 'Диспенсер этикеток', '标签剥离机'],
                    ['Etiketka applikatori', 'Label applicator', 'Аппликатор этикеток', '贴标机'],
                    $other, // last: the seller types what it is
                ]],
            ],
        ];
    }
}
