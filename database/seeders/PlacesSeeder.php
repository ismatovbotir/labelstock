<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use App\Models\Region;
use Illuminate\Database\Seeder;

/**
 * Countries, regions and cities for the seller's company address (2026-12-19). Uzbekistan: the 14 regions (12 viloyats,
 * Karakalpakstan, Tashkent city) with their SOATO codes (hippo.uz district ids start with them, so a company found by INN
 * gets its region) and their cities, the centre first. Names in uz (base), en, ru, zh; a missing zh falls back to uz.
 * Idempotent (by country code, region code, city name): run again to add new places; nothing is deleted.
 * A town not in the list is typed by the seller ("Other").
 */
class PlacesSeeder extends Seeder
{
    /** code, [uz, en, ru, zh], cities: [uz, en, ru, zh?] — the first city is the centre. */
    private const UZ = [
        ['26', ["Toshkent shahri", 'Tashkent city', 'город Ташкент', '塔什干市'], [
            ['Toshkent', 'Tashkent', 'Ташкент', '塔什干'],
        ]],
        ['27', ['Toshkent viloyati', 'Tashkent Region', 'Ташкентская область', '塔什干州'], [
            ['Nurafshon', 'Nurafshan', 'Нурафшан'],
            ['Olmaliq', 'Almalyk', 'Алмалык', '阿尔马雷克'], ['Angren', 'Angren', 'Ангрен', '安格连'],
            ['Bekobod', 'Bekabad', 'Бекабад', '别卡巴德'], ['Chirchiq', 'Chirchik', 'Чирчик', '奇尔奇克'],
            ['Ohangaron', 'Akhangaran', 'Ахангаран'], ["Yangiyo'l", 'Yangiyul', 'Янгиюль'], ["Bo'ka", 'Buka', 'Бука'],
            ["G'azalkent", 'Gazalkent', 'Газалкент'], ['Keles', 'Keles', 'Келес'], ['Parkent', 'Parkent', 'Паркент'],
            ['Piskent', 'Piskent', 'Пскент'], ['Chinoz', 'Chinaz', 'Чиназ'], ['Yangiobod', 'Yangiabad', 'Янгиабад'],
            ["Do'stobod", 'Dustabad', 'Дустабад'], ["To'ytepa", 'Tuytepa', 'Туйтепа'],
        ]],
        ['03', ['Andijon viloyati', 'Andijan Region', 'Андижанская область', '安集延州'], [
            ['Andijon', 'Andijan', 'Андижан', '安集延'],
            ['Asaka', 'Asaka', 'Асака'], ['Xonobod', 'Khanabad', 'Ханабад'], ['Qorasuv', 'Karasu', 'Карасу'],
            ['Shahrixon', 'Shahrikhan', 'Шахрихан'], ["Xo'jaobod", 'Khodjaabad', 'Ходжаабад'], ['Marhamat', 'Marhamat', 'Мархамат'],
            ['Paxtaobod', 'Pakhtaabad', 'Пахтаабад'], ["Qo'rg'ontepa", 'Kurgantepa', 'Кургантепа'], ["Poytug'", 'Paytug', 'Пайтуг'],
            ['Baliqchi', 'Balikchi', 'Балыкчи'], ['Jalaquduq', 'Jalakuduk', 'Джалакудук'],
        ]],
        ['06', ['Buxoro viloyati', 'Bukhara Region', 'Бухарская область', '布哈拉州'], [
            ['Buxoro', 'Bukhara', 'Бухара', '布哈拉'],
            ['Kogon', 'Kagan', 'Каган'], ["G'ijduvon", 'Gijduvan', 'Гиждуван'], ["Qorako'l", 'Karakul', 'Каракуль'],
            ['Romitan', 'Romitan', 'Ромитан'], ['Shofirkon', 'Shafirkan', 'Шафиркан'], ['Vobkent', 'Vabkent', 'Вабкент'],
            ['Olot', 'Alat', 'Алат'], ['Gazli', 'Gazli', 'Газли'], ['Qorovulbozor', 'Karaulbazar', 'Караулбазар'],
            ['Jondor', 'Jondor', 'Жондор'],
        ]],
        ['30', ["Farg'ona viloyati", 'Fergana Region', 'Ферганская область', '费尔干纳州'], [
            ["Farg'ona", 'Fergana', 'Фергана', '费尔干纳'],
            ["Qo'qon", 'Kokand', 'Коканд', '浩罕'], ["Marg'ilon", 'Margilan', 'Маргилан', '马尔吉兰'],
            ['Quvasoy', 'Kuvasay', 'Кувасай'], ['Quva', 'Kuva', 'Кува'], ['Rishton', 'Rishtan', 'Риштан'],
            ['Beshariq', 'Beshariq', 'Бешарык'], ['Oltiariq', 'Altiarik', 'Алтыарык'], ['Yaypan', 'Yaypan', 'Яйпан'],
            ['Toshloq', 'Tashlak', 'Ташлак'],
        ]],
        ['08', ['Jizzax viloyati', 'Jizzakh Region', 'Джизакская область', '吉扎克州'], [
            ['Jizzax', 'Jizzakh', 'Джизак', '吉扎克'],
            ["Do'stlik", 'Dustlik', 'Дустлик'], ["G'allaorol", 'Gallaaral', 'Галляарал'], ['Paxtakor', 'Pakhtakor', 'Пахтакор'],
            ['Zomin', 'Zaamin', 'Заамин'], ['Dashtobod', 'Dashtabad', 'Даштабад'], ['Gagarin', 'Gagarin', 'Гагарин'],
            ['Marjonbuloq', 'Marjanbulak', 'Марджанбулак'],
        ]],
        ['33', ['Xorazm viloyati', 'Khorezm Region', 'Хорезмская область', '花拉子模州'], [
            ['Urganch', 'Urgench', 'Ургенч', '乌尔根奇'],
            ['Xiva', 'Khiva', 'Хива', '希瓦'], ['Xonqa', 'Khanka', 'Ханка'], ['Hazorasp', 'Hazarasp', 'Хазарасп'],
            ['Shovot', 'Shavat', 'Шават'], ['Gurlan', 'Gurlen', 'Гурлен'], ['Pitnak', 'Pitnak', 'Питнак'],
            ["Bog'ot", 'Bagat', 'Багат'], ['Yangiariq', 'Yangiarik', 'Янгиарык'], ["Qo'shko'pir", 'Koshkupyr', 'Кошкупыр'],
        ]],
        ['14', ['Namangan viloyati', 'Namangan Region', 'Наманганская область', '纳曼干州'], [
            ['Namangan', 'Namangan', 'Наманган', '纳曼干'],
            ['Chust', 'Chust', 'Чуст'], ['Kosonsoy', 'Kasansay', 'Касансай'], ['Pop', 'Pap', 'Пап'],
            ["To'raqo'rg'on", 'Turakurgan', 'Туракурган'], ["Uchqo'rg'on", 'Uchkurgan', 'Учкурган'], ['Chortoq', 'Chartak', 'Чартак'],
            ["Yangiqo'rg'on", 'Yangikurgan', 'Янгикурган'], ['Haqqulobod', 'Khakkulabad', 'Хаккулабад'], ['Uychi', 'Uychi', 'Уйчи'],
        ]],
        ['12', ['Navoiy viloyati', 'Navoiy Region', 'Навоийская область', '纳沃伊州'], [
            ['Navoiy', 'Navoiy', 'Навои', '纳沃伊'],
            ['Zarafshon', 'Zarafshan', 'Зарафшан', '扎拉夫尚'], ['Uchquduq', 'Uchkuduk', 'Учкудук'], ['Nurota', 'Nurata', 'Нурата'],
            ['Qiziltepa', 'Kiziltepa', 'Кызылтепа'], ['Yangirabod', 'Yangirabad', 'Янгирабад'], ['Konimex', 'Kanimekh', 'Канимех'],
        ]],
        ['10', ['Qashqadaryo viloyati', 'Kashkadarya Region', 'Кашкадарьинская область', '卡什卡达里亚州'], [
            ['Qarshi', 'Karshi', 'Карши', '卡尔希'],
            ['Shahrisabz', 'Shahrisabz', 'Шахрисабз', '沙赫里萨布兹'], ['Kitob', 'Kitab', 'Китаб'], ["G'uzor", 'Guzar', 'Гузар'],
            ['Koson', 'Kasan', 'Касан'], ['Muborak', 'Mubarek', 'Мубарек'], ["Yakkabog'", 'Yakkabag', 'Яккабаг'],
            ['Qamashi', 'Kamashi', 'Камаши'], ['Beshkent', 'Beshkent', 'Бешкент'], ['Chiroqchi', 'Chirakchi', 'Чиракчи'],
            ['Tallimarjon', 'Talimarjan', 'Талимарджан'],
        ]],
        ['35', ["Qoraqalpog'iston Respublikasi", 'Republic of Karakalpakstan', 'Республика Каракалпакстан', '卡拉卡尔帕克斯坦共和国'], [
            ['Nukus', 'Nukus', 'Нукус', '努库斯'],
            ['Beruniy', 'Beruniy', 'Беруни'], ["Bo'ston", 'Buston', 'Бустон'], ['Chimboy', 'Chimbay', 'Чимбай'],
            ["Mang'it", 'Mangit', 'Мангит'], ["Mo'ynoq", 'Muynak', 'Муйнак'], ["Qo'ng'irot", 'Kungrad', 'Кунград'],
            ['Taxiatosh', 'Takhiatash', 'Тахиаташ'], ["To'rtko'l", 'Turtkul', 'Турткуль'], ["Xo'jayli", 'Khodjeyli', 'Ходжейли'],
            ['Shumanay', 'Shumanay', 'Шуманай'], ["Taxtako'pir", 'Takhtakupyr', 'Тахтакупыр'],
        ]],
        ['18', ['Samarqand viloyati', 'Samarkand Region', 'Самаркандская область', '撒马尔罕州'], [
            ['Samarqand', 'Samarkand', 'Самарканд', '撒马尔罕'],
            ["Kattaqo'rg'on", 'Kattakurgan', 'Каттакурган'], ['Urgut', 'Urgut', 'Ургут'], ["Bulung'ur", 'Bulungur', 'Булунгур'],
            ['Juma', 'Juma', 'Джума'], ['Ishtixon', 'Ishtikhan', 'Иштыхан'], ['Payariq', 'Payarik', 'Пайарык'],
            ['Chelak', 'Chelak', 'Челек'], ['Oqtosh', 'Aktash', 'Акташ'], ['Nurobod', 'Nurabad', 'Нурабад'],
            ['Loyish', 'Loish', 'Лаиш'], ['Jomboy', 'Jambay', 'Джамбай'],
        ]],
        ['24', ['Sirdaryo viloyati', 'Syrdarya Region', 'Сырдарьинская область', '锡尔河州'], [
            ['Guliston', 'Gulistan', 'Гулистан', '古利斯坦'],
            ['Yangiyer', 'Yangiyer', 'Янгиер'], ['Shirin', 'Shirin', 'Ширин'], ['Sirdaryo', 'Syrdarya', 'Сырдарья'],
            ['Baxt', 'Bakht', 'Бахт'], ['Boyovut', 'Bayaut', 'Баяут'],
        ]],
        ['22', ['Surxondaryo viloyati', 'Surkhandarya Region', 'Сурхандарьинская область', '苏尔汉河州'], [
            ['Termiz', 'Termez', 'Термез', '铁尔梅兹'],
            ['Denov', 'Denau', 'Денау'], ['Sherobod', 'Sherabad', 'Шерабад'], ["Sho'rchi", 'Shurchi', 'Шурчи'],
            ['Boysun', 'Baysun', 'Байсун'], ["Jarqo'rg'on", 'Jarkurgan', 'Джаркурган'], ["Qumqo'rg'on", 'Kumkurgan', 'Кумкурган'],
            ['Sariosiyo', 'Sariasiya', 'Сариасия'], ["Sharg'un", 'Shargun', 'Шаргунь'], ['Angor', 'Angor', 'Ангор'],
            ['Uzun', 'Uzun', 'Узун'],
        ]],
    ];

    public function run(): void
    {
        $country = Country::updateOrCreate(['code' => 'UZ'], ['name' => "O'zbekiston", 'sort' => 1]);
        $country->setTranslations('name', ['en' => 'Uzbekistan', 'ru' => 'Узбекистан', 'zh' => '乌兹别克斯坦'])->save();

        foreach (self::UZ as $r => [$code, $names, $cities]) {
            $region = Region::updateOrCreate(['country_id' => $country->id, 'code' => $code], ['name' => $names[0], 'sort' => $r + 1]);
            $region->setTranslations('name', self::i18n($names))->save();

            foreach ($cities as $c => $city) {
                $row = City::updateOrCreate(['region_id' => $region->id, 'name' => $city[0]], ['is_center' => $c === 0, 'sort' => $c + 1]);
                $row->setTranslations('name', self::i18n($city))->save();
            }
        }
    }

    /** @param  list<string>  $names  uz, en, ru, zh? */
    private static function i18n(array $names): array
    {
        return ['uz' => $names[0], 'en' => $names[1] ?? '', 'ru' => $names[2] ?? '', 'zh' => $names[3] ?? ''];
    }
}
