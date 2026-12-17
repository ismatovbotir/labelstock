/* ============================================================
   LabelStock — mockup i18n (uz / ru / en)
   Default: Uzbek. Client-side demo translation.
   Walks text nodes + [placeholder] and swaps by exact English
   source string. Untranslated strings gracefully stay English.
   The real app will use Laravel lang files + translatable DB columns.
   ============================================================ */
(function () {
  var DEFAULT = 'uz';
  var STORE = 'ls_lang';

  var TR = {
    ru: {
      // --- top bar / chrome ---
      'B2B SURPLUS & OVERSTOCK · LABELS · RIBBONS · PRINTERS · SCANNERS':
        'B2B ИЗЛИШКИ И ОСТАТКИ · ЭТИКЕТКИ · РИББОНЫ · ПРИНТЕРЫ · СКАНЕРЫ',
      'Help': 'Помощь',
      'Sell on LabelStock': 'Продавать на LabelStock',
      // --- nav ---
      'Home': 'Главная',
      'Thermal labels': 'Термоэтикетки',
      'Blank labels': 'Чистые этикетки',
      'Ribbons': 'Риббоны',
      'Printers': 'Принтеры',
      'Scanners': 'Сканеры',
      'Accessories': 'Аксессуары',
      '2,410 active lots': '2 410 активных лотов',
      // --- header ---
      'Search by material, size, core, brand…': 'Поиск по материалу, размеру, втулке, бренду…',
      'Search…': 'Поиск…',
      'Sign in': 'Войти',
      'List your stock': 'Разместить остатки',
      'List your stock →': 'Разместить остатки →',
      // --- home hero ---
      'The surplus label marketplace': 'Маркетплейс излишков этикеток',
      'Move overstock.': 'Продайте остатки.',
      'Source labels': 'Находите этикетки',
      'at surplus prices.': 'по ценам излишков.',
      'A B2B vitrin where producers and resellers clear surplus adhesive-label inventory — and buyers find exact stock by filtering on type, liner, core size, adhesive and width.':
        'B2B-витрина, где производители и реселлеры распродают излишки самоклеящихся этикеток, а покупатели находят нужное, фильтруя по типу, подложке, размеру втулки, клею и ширине.',
      'Browse the catalog →': 'Открыть каталог →',
      'How selling works': 'Как продавать',
      'Active lots': 'Активных лотов',
      'Verified sellers': 'Проверенных продавцов',
      'From / label': 'От / этикетка',
      'Fresh lots': 'Свежие лоты',
      'Live': 'В эфире',
      'Quote': 'Запрос',
      // --- categories section ---
      'Browse by category': 'По категориям',
      'Everything around the label': 'Всё вокруг этикетки',
      "One attribute model spans very different products — so filters stay relevant whether you're buying a label or a barcode scanner.":
        'Единая модель атрибутов охватывает очень разные товары — фильтры остаются актуальными, покупаете ли вы этикетку или сканер штрихкодов.',
      'View all →': 'Показать все →',
      'Blank & colored': 'Чистые и цветные',
      'Cores & cores': 'Втулки и адаптеры',
      'All surplus': 'Все излишки',
      'Paper, PP, PE and PET facestocks, plain or tinted.': 'Бумага, ПП, ПЭ и ПЭТ, обычные или цветные.',
      'Wax, resin and wax/resin TTR, in/out wound.': 'Воск, смола и воск/смола TTR, намотка внутрь/наружу.',
      'Desktop, industrial and mobile label printers.': 'Настольные, промышленные и мобильные принтеры.',
      '1D/2D handheld and fixed-mount barcode readers.': 'Ручные и стационарные сканеры 1D/2D.',
      'Cardboard cores, adapters and rewind shafts.': 'Картонные втулки, адаптеры и валы перемотки.',
      'Printheads, platen rollers, cleaning kits.': 'Печатающие головки, валы, наборы для чистки.',
      'Browse every active lot with full filtering.': 'Просматривайте все лоты с полной фильтрацией.',
      // --- featured / listings ---
      'Fresh overstock': 'Свежие остатки',
      'Recently listed lots': 'Недавно добавленные лоты',
      'Open catalog →': 'Открыть каталог →',
      'Featured': 'Рекомендуем',
      'In stock': 'В наличии',
      'Low stock': 'Мало',
      'New': 'Новое',
      'Open box': 'Вскрытая упаковка',
      'Request quote': 'Запросить цену',
      'Thermal transfer': 'Термотрансфер',
      'Direct thermal': 'Прямая термопечать',
      'Wax/resin ribbon': 'Воск/смола риббон',
      'Industrial printer': 'Промышленный принтер',
      'Core': 'Втулка',
      'Liner': 'Подложка',
      'Width': 'Ширина',
      'Available': 'Доступно',
      'Per roll': 'В рулоне',
      'Adhesive': 'Клей',
      'Units': 'Штук',
      'Print': 'Печать',
      'Wound': 'Намотка',
      'Type': 'Тип',
      'Avail': 'Дост.',
      'Adh.': 'Клей',
      // --- value props ---
      'For buyers': 'Покупателям',
      'Find exact stock, fast': 'Быстро находите нужное',
      'Filter on real specs': 'Фильтр по реальным характеристикам',
      'Type, liner, core, adhesive, width, labels-per-roll — facets that match how the industry actually buys.':
        'Тип, подложка, втулка, клей, ширина, этикеток в рулоне — параметры, по которым реально закупают в отрасли.',
      'Compare lots side by side': 'Сравнивайте лоты рядом',
      'Quantities, MOQ, condition and manufacture date on every listing.':
        'Количество, МЗП, состояние и дата производства в каждом лоте.',
      'Contact the seller or request a quote': 'Свяжитесь с продавцом или запросите цену',
      'Negotiate B2B terms directly — no forced checkout.':
        'Договаривайтесь об условиях B2B напрямую — без принудительной оплаты.',
      'For sellers': 'Продавцам',
      'Turn dead stock into cash': 'Превратите неликвид в деньги',
      'Register your company': 'Зарегистрируйте компанию',
      'Self-serve seller account — multiple staff logins per company.':
        'Самостоятельный кабинет продавца — несколько сотрудников на компанию.',
      'List surplus in minutes': 'Разместите остатки за минуты',
      'Pick a category, fill the spec form, set quantity and price or "request quote".':
        'Выберите категорию, заполните характеристики, укажите количество и цену или «запрос цены».',
      'Reach verified buyers': 'Достигайте проверенных покупателей',
      'Listings are moderated, then surfaced to buyers filtering for exactly your stock.':
        'Объявления проходят модерацию и показываются покупателям, которые ищут именно ваш товар.',
      // --- CTA band ---
      'Sitting on surplus label inventory?': 'Есть излишки этикеток на складе?',
      'List it on LabelStock and reach buyers searching by your exact specs.':
        'Разместите их на LabelStock и найдите покупателей по точным характеристикам.',
      // --- footer ---
      'The B2B vitrin for surplus and overstock adhesive-label inventory and related equipment.':
        'B2B-витрина для излишков и остатков самоклеящихся этикеток и сопутствующего оборудования.',
      'Catalog': 'Каталог',
      'Sellers': 'Продавцам',
      'Company': 'Компания',
      'Printers & scanners': 'Принтеры и сканеры',
      'How it works': 'Как это работает',
      'Seller dashboard': 'Кабинет продавца',
      'Pricing': 'Тарифы',
      'About': 'О нас',
      'Contact': 'Контакты',
      'Terms': 'Условия',
      'Privacy': 'Конфиденциальность',
      // --- breadcrumb / catalog ---
      'Filters': 'Фильтры',
      'Clear all': 'Сбросить все',
      'Product type': 'Тип продукта',
      'Core size': 'Размер втулки',
      'Width (mm)': 'Ширина (мм)',
      'Facestock': 'Материал',
      'Condition & seller': 'Состояние и продавец',
      'Blank / colored': 'Чистые / цветные',
      'TTR ribbon': 'TTR риббон',
      'Glassine': 'Глассин',
      'Kraft': 'Крафт',
      'Linerless': 'Безлайнерные',
      'Permanent': 'Постоянный',
      'Removable': 'Съёмный',
      'Freezer / deep-freeze': 'Морозильный',
      'High-tack': 'Высокая адгезия',
      'Paper': 'Бумага',
      'Vellum': 'Веллум',
      'Surplus / overstock': 'Излишки / остатки',
      'Verified sellers only': 'Только проверенные продавцы',
      '318 lots in Thermal transfer · 76 mm core': '318 лотов: Термотрансфер · втулка 76 мм',
      'Sort: Most recent': 'Сортировка: Новые',
      'Price: low → high': 'Цена: по возрастанию',
      'Price: high → low': 'Цена: по убыванию',
      'Quantity available': 'Доступное количество',
      'Expiry: soonest': 'Срок годности: ближайший',
      '⚲ Filters': '⚲ Фильтры',
      'Condition:': 'Состояние:',
      'Type:': 'Тип:',
      'Core:': 'Втулка:',
      'Liner:': 'Подложка:',
      'Width:': 'Ширина:',
      'Surplus': 'Излишки',
      '← Prev': '← Назад',
      'Next →': 'Далее →',
      // --- listing detail ---
      'Surplus price': 'Цена излишков',
      'Minimum order': 'Минимальный заказ',
      'Unit': 'Единица',
      'Lead time': 'Срок поставки',
      'Message seller': 'Написать продавцу',
      'Filterable specifications': 'Фильтруемые характеристики',
      'Lot & condition': 'Лот и состояние',
      'Dimensions (W × H)': 'Размеры (Ш × В)',
      'Outer diameter': 'Внешний диаметр',
      'Labels per roll': 'Этикеток в рулоне',
      'Winding': 'Намотка',
      'Perforation': 'Перфорация',
      'Condition': 'Состояние',
      'Manufacture date': 'Дата производства',
      'Recommended use-by': 'Рекомендуемый срок',
      'Location': 'Местоположение',
      'Seller notes': 'Заметки продавца',
      'Verified': 'Проверен',
      'Avg reply': 'Средний ответ',
      'Rating': 'Рейтинг',
      'Verified company': 'Проверенная компания',
      'VAT on file': 'ИНН/НДС подтверждён',
      'View all lots from this seller →': 'Все лоты продавца →',
      'Similar lots': 'Похожие лоты',
      'Comparable thermal-transfer stock': 'Сопоставимые термотрансферные остатки',
      'See all →': 'Все →',
      'Surplus lot': 'Лот излишков',
      // --- category page ---
      'Category': 'Категория',
      'Browse all thermal labels →': 'Все термоэтикетки →',
      'Popular filters': 'Популярные фильтры',
      'Sub-categories': 'Подкатегории',
      'Choose a type to start filtering': 'Выберите тип, чтобы начать фильтрацию',
      'Freezer & deep-freeze': 'Морозильные',
      'Synthetic / PP & PET': 'Синтетические / ПП и ПЭТ',
      'Colored thermal': 'Цветные термо',
      'Special shapes': 'Особые формы',
      'Filter on core size': 'Фильтр по втулке',
      'Filter on liner': 'Фильтр по подложке',
      'Filter on adhesive': 'Фильтр по клею',
      'In this category': 'В этой категории',
      'Top thermal-label lots': 'Лучшие лоты термоэтикеток',
      'Open full catalog →': 'Открыть весь каталог →',
      'Freezer-grade': 'Морозильные',
      'Synthetic PP': 'Синтетика ПП',
      'MOQ': 'МЗП',
      // --- footer bottom ---
      '© 2026 LABELSTOCK · MOCKUP': '© 2026 LABELSTOCK · МАКЕТ',
      'PHASE 1 VITRIN · STATIC SAMPLE': 'ФАЗА 1 ВИТРИНА · СТАТИЧНЫЙ ОБРАЗЕЦ',
      // --- admin panel ---
      'Admin panel': 'Панель администратора',
      'Viewing as': 'Режим просмотра',
      'Super-admin': 'Супер-админ',
      'Admin': 'Админ',
      'Dashboard': 'Обзор',
      'Sign out': 'Выйти',
      'Back to site': 'Вернуться на сайт',
      'Moderation': 'Модерация',
      'Moderation queue': 'Очередь модерации',
      'All listings': 'Все объявления',
      'Marketplace': 'Маркетплейс',
      'Users & admins': 'Пользователи и админы',
      'Categories & attributes': 'Категории и атрибуты',
      'Platform': 'Платформа',
      'Monetization': 'Монетизация',
      'Settings': 'Настройки',
      'Activity log': 'Журнал действий',
      'Soon': 'Скоро',
      'Add listing': 'Добавить объявление',
      'My listings': 'Мои объявления',
      'Sales': 'Продажи',
      'Orders': 'Заказы',
      'Quote requests': 'Запросы цен',
      'Messages': 'Сообщения',
      'Pending moderation': 'На модерации',
      'New sellers this week': 'Новые продавцы за неделю',
      'Awaiting your review before going live.': 'Ожидают вашей проверки перед публикацией.',
      'Approve': 'Одобрить',
      'Reject': 'Отклонить',
      'View': 'Открыть',
      'Listing': 'Объявление',
      'Seller': 'Продавец',
      'Submitted': 'Отправлено',
      'Status': 'Статус',
      'Pending review': 'Ожидает проверки',
      'New seller': 'Новый продавец',
      'My active lots': 'Мои активные лоты',
      'New orders': 'Новые заказы',
      'Open quote requests': 'Открытые запросы цен',
      'Recent orders': 'Последние заказы',
      'New orders and quote requests to handle.': 'Новые заказы и запросы цен в работе.',
      'Order': 'Заказ',
      'Buyer': 'Покупатель',
      'Items': 'Позиции',
      'Total': 'Сумма',
      'Paid': 'Оплачен',
      'Processing': 'В обработке',
      'Shipped': 'Отгружен',
      'Awaiting reply': 'Ждёт ответа',
      'Today': 'Сегодня',
      'Yesterday': 'Вчера',
      'ADMIN PANEL · STATIC SAMPLE': 'АДМИН-ПАНЕЛЬ · СТАТИЧНЫЙ ОБРАЗЕЦ'
    },

    uz: {
      'B2B SURPLUS & OVERSTOCK · LABELS · RIBBONS · PRINTERS · SCANNERS':
        'B2B ORTIQCHA VA QOLDIQ ZAXIRA · ETIKETKALAR · RIBBONLAR · PRINTERLAR · SKANERLAR',
      'Help': 'Yordam',
      'Sell on LabelStock': "LabelStock'da soting",
      'Home': 'Bosh sahifa',
      'Thermal labels': 'Termo etiketkalar',
      'Blank labels': "Bo'sh etiketkalar",
      'Ribbons': 'Ribbonlar',
      'Printers': 'Printerlar',
      'Scanners': 'Skanerlar',
      'Accessories': 'Aksessuarlar',
      '2,410 active lots': '2 410 ta faol lot',
      'Search by material, size, core, brand…': "Material, o'lcham, g'altak, brend bo'yicha qidirish…",
      'Search…': 'Qidirish…',
      'Sign in': 'Kirish',
      'List your stock': 'Zaxirangizni joylang',
      'List your stock →': 'Zaxirangizni joylang →',
      'The surplus label marketplace': 'Ortiqcha etiketkalar bozori',
      'Move overstock.': 'Zaxirani soting.',
      'Source labels': 'Etiketka toping',
      'at surplus prices.': 'arzon narxlarda.',
      'A B2B vitrin where producers and resellers clear surplus adhesive-label inventory — and buyers find exact stock by filtering on type, liner, core size, adhesive and width.':
        "B2B-vitrina: ishlab chiqaruvchilar va sotuvchilar ortiqcha yopishqoq etiketka zaxirasini sotadi, xaridorlar esa turi, lineri, g'altak o'lchami, yelimi va eni bo'yicha filtrlab kerakli mahsulotni topadi.",
      'Browse the catalog →': "Katalogni ko'rish →",
      'How selling works': 'Sotish qanday ishlaydi',
      'Active lots': 'Faol lotlar',
      'Verified sellers': 'Tasdiqlangan sotuvchilar',
      'From / label': 'Dan / etiketka',
      'Fresh lots': 'Yangi lotlar',
      'Live': 'Jonli',
      'Quote': "So'rov",
      'Browse by category': "Kategoriyalar bo'yicha",
      'Everything around the label': 'Etiketka atrofidagi hamma narsa',
      "One attribute model spans very different products — so filters stay relevant whether you're buying a label or a barcode scanner.":
        "Yagona atribut modeli juda xilma-xil mahsulotlarni qamraydi — etiketka yoki shtrix-kod skaneri olasizmi, filtrlar dolzarb qoladi.",
      'View all →': "Barchasini ko'rish →",
      'Blank & colored': "Bo'sh va rangli",
      'Cores & cores': "G'altak va adapterlar",
      'All surplus': 'Barcha zaxira',
      'Paper, PP, PE and PET facestocks, plain or tinted.': 'Qog\'oz, PP, PE va PET yuzalar, oddiy yoki rangli.',
      'Wax, resin and wax/resin TTR, in/out wound.': "Mum, qatron va mum/qatron TTR, ichki/tashqi o'ralgan.",
      'Desktop, industrial and mobile label printers.': 'Stol usti, sanoat va mobil etiketka printerlari.',
      '1D/2D handheld and fixed-mount barcode readers.': "1D/2D qo'lda va statsionar shtrix-kod skanerlari.",
      'Cardboard cores, adapters and rewind shafts.': "Karton g'altaklar, adapterlar va o'rash vallari.",
      'Printheads, platen rollers, cleaning kits.': 'Chop etish kallaklari, vallar, tozalash toʻplamlari.',
      'Browse every active lot with full filtering.': "Barcha faol lotlarni to'liq filtrlash bilan ko'ring.",
      'Fresh overstock': 'Yangi qoldiq zaxira',
      'Recently listed lots': "Yaqinda joylangan lotlar",
      'Open catalog →': 'Katalogni ochish →',
      'Featured': 'Tavsiya',
      'In stock': 'Mavjud',
      'Low stock': 'Kam qoldi',
      'New': 'Yangi',
      'Open box': 'Ochilgan quti',
      'Request quote': "Narx so'rash",
      'Thermal transfer': 'Termotransfer',
      'Direct thermal': "To'g'ridan-to'g'ri termo",
      'Wax/resin ribbon': 'Mum/qatron ribbon',
      'Industrial printer': 'Sanoat printeri',
      'Core': "G'altak",
      'Liner': 'Liner (asos)',
      'Width': 'Eni',
      'Available': 'Mavjud',
      'Per roll': 'Rulonda',
      'Adhesive': 'Yelim',
      'Units': 'Dona',
      'Print': 'Chop etish',
      'Wound': "O'rash",
      'Type': 'Turi',
      'Avail': 'Mavjud',
      'Adh.': 'Yelim',
      'For buyers': 'Xaridorlarga',
      'Find exact stock, fast': 'Keraklisini tez toping',
      'Filter on real specs': 'Haqiqiy xususiyatlar bo\'yicha filtr',
      'Type, liner, core, adhesive, width, labels-per-roll — facets that match how the industry actually buys.':
        "Turi, lineri, g'altak, yelim, eni, rulondagi etiketka — soha aslida qanday xarid qilsa, shunga mos parametrlar.",
      'Compare lots side by side': 'Lotlarni yonma-yon solishtiring',
      'Quantities, MOQ, condition and manufacture date on every listing.':
        'Har bir lotda miqdor, minimal buyurtma, holati va ishlab chiqarilgan sana.',
      'Contact the seller or request a quote': "Sotuvchiga murojaat qiling yoki narx so'rang",
      'Negotiate B2B terms directly — no forced checkout.':
        "B2B shartlarini to'g'ridan-to'g'ri kelishing — majburiy to'lovsiz.",
      'For sellers': 'Sotuvchilarga',
      'Turn dead stock into cash': "Turg'un zaxirani pulga aylantiring",
      'Register your company': "Kompaniyangizni ro'yxatdan o'tkazing",
      'Self-serve seller account — multiple staff logins per company.':
        "Mustaqil sotuvchi kabineti — bitta kompaniyaga bir nechta xodim.",
      'List surplus in minutes': 'Zaxirani bir necha daqiqada joylang',
      'Pick a category, fill the spec form, set quantity and price or "request quote".':
        "Kategoriyani tanlang, xususiyatlarni to'ldiring, miqdor va narx yoki «narx so'rash»ni belgilang.",
      'Reach verified buyers': 'Tasdiqlangan xaridorlarga yeting',
      'Listings are moderated, then surfaced to buyers filtering for exactly your stock.':
        "E'lonlar moderatsiyadan o'tadi va aynan sizning mahsulotingizni qidirayotgan xaridorlarga ko'rsatiladi.",
      'Sitting on surplus label inventory?': 'Omborda ortiqcha etiketka zaxirasi bormi?',
      'List it on LabelStock and reach buyers searching by your exact specs.':
        "Ularni LabelStock'da joylang va aniq xususiyatlar bo'yicha qidirayotgan xaridorlarni toping.",
      'The B2B vitrin for surplus and overstock adhesive-label inventory and related equipment.':
        'Ortiqcha va qoldiq yopishqoq etiketka zaxirasi va tegishli jihozlar uchun B2B-vitrina.',
      'Catalog': 'Katalog',
      'Sellers': 'Sotuvchilarga',
      'Company': 'Kompaniya',
      'Printers & scanners': 'Printer va skanerlar',
      'How it works': 'Qanday ishlaydi',
      'Seller dashboard': 'Sotuvchi paneli',
      'Pricing': 'Tariflar',
      'About': 'Biz haqimizda',
      'Contact': 'Aloqa',
      'Terms': 'Shartlar',
      'Privacy': 'Maxfiylik',
      'Filters': 'Filtrlar',
      'Clear all': 'Hammasini tozalash',
      'Product type': 'Mahsulot turi',
      'Core size': "G'altak o'lchami",
      'Width (mm)': 'Eni (mm)',
      'Facestock': 'Yuza material',
      'Condition & seller': 'Holati va sotuvchi',
      'Blank / colored': "Bo'sh / rangli",
      'TTR ribbon': 'TTR ribbon',
      'Glassine': 'Glassin',
      'Kraft': 'Kraft',
      'Linerless': 'Linersiz',
      'Permanent': 'Doimiy',
      'Removable': 'Yechiladigan',
      'Freezer / deep-freeze': 'Muzlatgichbop',
      'High-tack': 'Yuqori yopishqoq',
      'Paper': "Qog'oz",
      'Vellum': 'Vellum',
      'Surplus / overstock': 'Ortiqcha / qoldiq',
      'Verified sellers only': 'Faqat tasdiqlangan sotuvchilar',
      '318 lots in Thermal transfer · 76 mm core': "318 ta lot: Termotransfer · 76 mm g'altak",
      'Sort: Most recent': 'Saralash: Eng yangi',
      'Price: low → high': "Narx: o'sish bo'yicha",
      'Price: high → low': 'Narx: kamayish boʻyicha',
      'Quantity available': 'Mavjud miqdor',
      'Expiry: soonest': 'Yaroqlilik: eng yaqin',
      '⚲ Filters': '⚲ Filtrlar',
      'Condition:': 'Holati:',
      'Type:': 'Turi:',
      'Core:': "G'altak:",
      'Liner:': 'Liner:',
      'Width:': 'Eni:',
      'Surplus': 'Ortiqcha',
      '← Prev': '← Oldingi',
      'Next →': 'Keyingi →',
      'Surplus price': 'Zaxira narxi',
      'Minimum order': 'Minimal buyurtma',
      'Unit': 'Birlik',
      'Lead time': 'Yetkazish muddati',
      'Message seller': 'Sotuvchiga yozish',
      'Filterable specifications': 'Filtrlanadigan xususiyatlar',
      'Lot & condition': 'Lot va holati',
      'Dimensions (W × H)': "O'lchamlari (En × Bo'y)",
      'Outer diameter': 'Tashqi diametr',
      'Labels per roll': 'Rulondagi etiketka',
      'Winding': "O'rash",
      'Perforation': 'Perforatsiya',
      'Condition': 'Holati',
      'Manufacture date': 'Ishlab chiqarilgan sana',
      'Recommended use-by': 'Tavsiya etilgan muddat',
      'Location': 'Manzil',
      'Seller notes': 'Sotuvchi izohi',
      'Verified': 'Tasdiqlangan',
      'Avg reply': "O'rtacha javob",
      'Rating': 'Reyting',
      'Verified company': 'Tasdiqlangan kompaniya',
      'VAT on file': 'STIR/QQS mavjud',
      'View all lots from this seller →': 'Sotuvchining barcha lotlari →',
      'Similar lots': "O'xshash lotlar",
      'Comparable thermal-transfer stock': "O'xshash termotransfer zaxira",
      'See all →': 'Barchasi →',
      'Surplus lot': 'Ortiqcha lot',
      'Category': 'Kategoriya',
      'Browse all thermal labels →': 'Barcha termo etiketkalar →',
      'Popular filters': 'Ommabop filtrlar',
      'Sub-categories': 'Sub-kategoriyalar',
      'Choose a type to start filtering': 'Filtrlashni boshlash uchun turini tanlang',
      'Freezer & deep-freeze': 'Muzlatgichbop',
      'Synthetic / PP & PET': 'Sintetik / PP va PET',
      'Colored thermal': 'Rangli termo',
      'Special shapes': 'Maxsus shakllar',
      'Filter on core size': "G'altak bo'yicha filtr",
      'Filter on liner': "Liner bo'yicha filtr",
      'Filter on adhesive': "Yelim bo'yicha filtr",
      'In this category': 'Ushbu kategoriyada',
      'Top thermal-label lots': 'Eng yaxshi termo etiketka lotlari',
      'Open full catalog →': "To'liq katalogni ochish →",
      'Freezer-grade': 'Muzlatgichbop',
      'Synthetic PP': 'Sintetik PP',
      'MOQ': 'MShM',
      '© 2026 LABELSTOCK · MOCKUP': '© 2026 LABELSTOCK · MAKET',
      'PHASE 1 VITRIN · STATIC SAMPLE': "1-BOSQICH VITRINA · STATIK NAMUNA",
      // --- admin panel ---
      'Admin panel': 'Admin panel',
      'Viewing as': "Ko'rish rejimi",
      'Super-admin': 'Super-admin',
      'Admin': 'Admin',
      'Dashboard': "Umumiy ko'rinish",
      'Sign out': 'Chiqish',
      'Back to site': 'Saytga qaytish',
      'Moderation': 'Moderatsiya',
      'Moderation queue': 'Moderatsiya navbati',
      'All listings': "Barcha e'lonlar",
      'Marketplace': 'Marketpleys',
      'Users & admins': 'Foydalanuvchilar va adminlar',
      'Categories & attributes': 'Kategoriya va atributlar',
      'Platform': 'Platforma',
      'Monetization': 'Monetizatsiya',
      'Settings': 'Sozlamalar',
      'Activity log': 'Amallar jurnali',
      'Soon': 'Tez orada',
      'Add listing': "E'lon qo'shish",
      'My listings': "Mening e'lonlarim",
      'Sales': 'Savdo',
      'Orders': 'Buyurtmalar',
      'Quote requests': "Narx so'rovlari",
      'Messages': 'Xabarlar',
      'Pending moderation': 'Moderatsiyada',
      'New sellers this week': 'Bu hafta yangi sotuvchilar',
      'Awaiting your review before going live.': 'Nashrdan oldin tekshiruvingizni kutmoqda.',
      'Approve': 'Tasdiqlash',
      'Reject': 'Rad etish',
      'View': "Ko'rish",
      'Listing': "E'lon",
      'Seller': 'Sotuvchi',
      'Submitted': 'Yuborilgan',
      'Status': 'Holat',
      'Pending review': 'Tekshiruv kutilmoqda',
      'New seller': 'Yangi sotuvchi',
      'My active lots': 'Mening faol lotlarim',
      'New orders': 'Yangi buyurtmalar',
      'Open quote requests': "Ochiq narx so'rovlari",
      'Recent orders': "So'nggi buyurtmalar",
      'New orders and quote requests to handle.': "Ko'rib chiqish kerak bo'lgan yangi buyurtmalar va narx so'rovlari.",
      'Order': 'Buyurtma',
      'Buyer': 'Xaridor',
      'Items': 'Pozitsiyalar',
      'Total': 'Jami',
      'Paid': "To'langan",
      'Processing': 'Jarayonda',
      'Shipped': "Jo'natildi",
      'Awaiting reply': 'Javob kutilmoqda',
      'Today': 'Bugun',
      'Yesterday': 'Kecha',
      'ADMIN PANEL · STATIC SAMPLE': 'ADMIN PANEL · STATIK NAMUNA'
    }
  };

  var nodes = [];
  var phEls = [];

  function collect() {
    var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) {
        if (!n.nodeValue || !n.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
        var p = n.parentNode;
        if (!p) return NodeFilter.FILTER_REJECT;
        var tag = p.nodeName;
        if (tag === 'SCRIPT' || tag === 'STYLE') return NodeFilter.FILTER_REJECT;
        if (p.closest && p.closest('[data-lang-switch]')) return NodeFilter.FILTER_REJECT;
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    var n;
    while ((n = walker.nextNode())) nodes.push({ node: n, orig: n.nodeValue });
    var list = document.querySelectorAll('[placeholder]');
    for (var i = 0; i < list.length; i++) phEls.push({ el: list[i], orig: list[i].getAttribute('placeholder') });
  }

  function lookup(lang, orig) {
    if (lang === 'en') return null;
    var d = TR[lang];
    var key = orig.trim();
    if (d && Object.prototype.hasOwnProperty.call(d, key)) return d[key];
    return null;
  }

  function apply(lang) {
    for (var i = 0; i < nodes.length; i++) {
      var orig = nodes[i].orig;
      var t = lookup(lang, orig);
      if (t === null) { nodes[i].node.nodeValue = orig; continue; }
      var lead = orig.match(/^\s*/)[0];
      var trail = orig.match(/\s*$/)[0];
      nodes[i].node.nodeValue = lead + t + trail;
    }
    for (var j = 0; j < phEls.length; j++) {
      var t2 = lookup(lang, phEls[j].orig);
      phEls[j].el.setAttribute('placeholder', t2 === null ? phEls[j].orig : t2);
    }
    document.documentElement.lang = lang;
    var btns = document.querySelectorAll('[data-lang]');
    for (var k = 0; k < btns.length; k++) {
      btns[k].classList.toggle('on', btns[k].getAttribute('data-lang') === lang);
    }
    try { localStorage.setItem(STORE, lang); } catch (e) {}
  }

  function init() {
    collect();
    var lang = DEFAULT;
    try { var s = localStorage.getItem(STORE); if (s) lang = s; } catch (e) {}
    var btns = document.querySelectorAll('[data-lang]');
    for (var i = 0; i < btns.length; i++) {
      (function (b) {
        b.addEventListener('click', function () { apply(b.getAttribute('data-lang')); });
      })(btns[i]);
    }
    apply(lang);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
