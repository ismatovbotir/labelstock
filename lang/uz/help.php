<?php

// Sotuvchi yordam paneli. Faqat sotuvchi va xaridorlar ishlatadigan narsalar.
return [
    'button' => 'Yordam',
    'title' => 'Yordam',
    'tabs' => ['page' => 'Shu sahifa', 'why' => 'Nega LabelStock', 'terms' => 'Atamalar'],
    'close' => 'Yopish',

    'why_intro' => 'LabelStock — etiketkalar va ular bilan bog\'liq hamma narsa uchun ulgurji savdo maydoni. Ishlab chiqaruvchilar, qayta sotuvchilar va ortiqcha mahsuloti qolgan kompaniyalar Stockini shu yerga qo\'yadi, biznes xaridorlar esa uni aniq parametrlar bo\'yicha topadi.',
    'why' => [
        ['t' => 'Ortiqcha mahsulotni pulga aylantiring', 'p' => 'Endi to\'g\'ri kelmaydigan etiketkalar (o\'lcham noto\'g\'ri, mahsulot o\'zgargan, ortiqcha chop etilgan) Stockingizda joy egallab yotadi. Bu yerda xaridorlar o\'lcham, vtulka, material va o\'ram bo\'yicha qidiradi, shuning uchun aynan sizning partiyangiz kerak bo\'lgan xaridor uni topadi.'],
        ['t' => 'Etiketka va termoqog\'oz bepul', 'p' => 'Etiketka va termoqog\'oz joylash bepul. Ribbon, printer, TSD, skaner va aksessuarlar u yerdagi birinchi tasdiqlangan partiyangizdan boshlab :months oy bepul, keyin oyiga :price :currency. Oy to\'lanmasa, e\'lonlaringiz saqlanadi va to\'lov bilan darhol qaytadi.'],
        ['t' => 'Tavsif yozish shart emas', 'p' => 'Qiymatlarni ro\'yxatdan tanlaysiz, nom va havola o\'zi yaratiladi. Etiketka, termoqog\'oz va ribbon kiritganingiz bo\'yicha masshtabda chiziladi: xaridor o\'lcham, podlojka va rulonni suratsiz ko\'radi.'],
        ['t' => 'So\'rovlar to\'g\'ri Telegramga', 'p' => 'Har bir xaridor so\'rovi Telegramga xaridor kontaktlari va qayerdan kelgani bilan keladi. "Ishda", "Kelishildi" yoki "Bekor qilindi" deb belgilang; ochiq so\'rovlar har 5 kunda eslatiladi, hech bir bitim unutilmaydi. Savolingiz bormi? Botga oddiy yozing: u LabelStock yordami, maqolalari va jonli katalog asosida javob beradi.'],
        ['t' => 'O\'z ulgurji do\'koningiz', 'p' => 'Tasdiqlangan kompaniya Kompaniya sahifasida o\'z Telegram botini (@BotFather dan) ulashi mumkin. Bot faqat sizning mahsulotlaringiz va logotipingiz bilan do\'kon ochadi: uni doimiy mijozlaringizga yuboring — sayt qurmasdan ulgurji vitrina. Undan kelgan so\'rovlar ham LabelStock orqali sizga keladi.'],
        ['t' => 'Xaridor ishonadigan kompaniya', 'p' => 'INN davlat reyestrida tekshiriladi. Xaridorlar "Tasdiqlangan kompaniya", QQS to\'lovchi ekaningiz va partiyalaringizda logotipingizni ko\'radi.'],
        ['t' => 'Hisob-fakturaga tayyor', 'p' => 'Har bir partiyada ESF hisob-fakturasi uchun MXIK va qadoq kodi bo\'lishi mumkin; xaridor ularni so\'rashdan oldin ko\'radi.'],
        ['t' => 'Stockdagi qutilar uchun yorliqlar', 'p' => 'Partiyaning har bir qutisi uchun 58 × 40 mm yorliq chop eting: partiya №, N / M quti, qutida nima borligi va partiya sahifasiga QR kod. Stockdagi qutilar tartibli turadi, kodni skanerlagan xaridor partiyani ko\'radi. Tezkor sotuvda yuborilgandan so\'ng darhol. Partiya tasdiqlanganda botdagi xabarda «Quti yorliqlari PDF» tugmasi bor: fayl bir-ikki daqiqada Telegramingizga keladi.'],
        ['t' => 'Bitta etiketka — ko\'p sotuvchi', 'p' => 'Bir xil etiketka bir necha sotuvchidan bitta kartochka bo\'lib, har bir sotuvchining partiyasi, narxi va qoldig\'i bilan chiqadi. Xaridor bir joyda solishtiradi, sizning partiyangiz keyinroq qo\'yilgan bo\'lsa ham boshqalar yonida turadi.'],
    ],

    'terms' => [
        ['t' => 'Mahsulot (item)', 'p' => 'Etiketka nima ekani: o\'lcham, shakl, material, rang, yelim, podlojka. Mahsulotlar barcha sotuvchilar uchun umumiy. Formaning 1-qadamida mavjud mahsulotni tanlang ("Aynan shu") yoki yangisini tasvirlang.'],
        ['t' => 'Partiya', 'p' => 'Mahsulotning sizdagi lot: miqdor, vtulka, rulondagi etiketkalar, o\'ram, ishlov, narx. Yangi lot har doim yangi partiya, mahsulot bir xil bo\'lsa ham. Etiketka rulonda yoki fan-fold (taxlangan) bo\'ladi: fan-foldda vtulka va o\'ram yo\'q, u taxlamda sanaladi.'],
        ['t' => 'Tekshiruv', 'p' => 'Yangi partiyalar va ulardagi o\'zgarishlarni xaridorlar ko\'rishidan oldin LabelStock tekshiradi: qoralama → tekshiruvda → e\'londa (yoki sabab bilan qaytariladi). Miqdor, narx va mavjudlikni istalgan vaqt qayta tekshiruvsiz o\'zgartirasiz.'],
        ['t' => 'Partiya muddati', 'p' => 'Etiketka va termoqog\'oz tasdiqlangandan keyin 1 oy ko\'rsatiladi. Tugashiga 3 kun qolganda Telegram "Uzaytirish" tugmasi bilan eslatadi; uzaytirish qayta tekshiruvsiz. Uskunalar va ribbonlar muddatsiz.'],
        ['t' => 'Mavjud / Tugagan', 'p' => 'Miqdor 0 — tugagan: partiya ko\'rinib turadi, "Tugagan" belgisi bilan, so\'rov formasisiz. Miqdor qo\'shsangiz, yana mavjud bo\'ladi.'],
        ['t' => 'Qanday sotasiz', 'p' => 'Rulonli mahsulotlar uchun: rulonlab, qutilab yoki faqat butun partiya. Xaridor faqat shu birlikda va sizda borigacha so\'raydi.'],
        ['t' => 'Birlik narxi', 'p' => 'Har bir partiyada birlik narxi bor. Qadoq (rulondagi etiketkalar, qutidagi rulonlar) to\'ldirilsa, boshqa birliklar narxi hisoblanadi va ≈ bilan belgilanadi; o\'z narxingizni yozishingiz ham mumkin. Uskunada bitta sotuv narxi bor; miqdori faqat ma\'lumot uchun.'],
        ['t' => 'Partiya № va quti yorliqlari', 'p' => 'Har bir partiyaning raqami bor (26 belgili kod, masalan 01JFX3K8Q2M7XB9ZC4T6WVN0RD). "Quti yorliqlari" tugmasi har bir qutiga shu raqam, quti raqami (3 / 12) va QR kodli 58 × 40 mm yorliq chop etadi; chop eting yoki PDF yuklab oling. Qutilar soni qadoqdan olinadi, o\'zgartirishingiz mumkin. QR kodni skanerlagan xaridor mobil raqami bilan fikr yuborishi mumkin: u Telegramga va «So\'rovlar» bo\'limiga keladi, e\'lon qilinmaydi.'],
        ['t' => 'So\'rov', 'p' => 'Xaridorning bitta partiyaga so\'rovi: yangi → ishda → kelishildi yoki bekor qilindi. Xaridorga o\'zingiz telefon, Telegram yoki email orqali javob berasiz.'],
        ['t' => 'MXIK va qadoq kodi', 'p' => 'ESF hisob-fakturasi uchun soliq klassifikatori kodlari (tasnif.soliq.uz): 17 raqam va 20 raqamgacha. Ko\'p toifalarda ular o\'zi to\'ldiriladi; mahsulotingiz boshqacha bo\'lsa, o\'zgartiring.'],
        ['t' => 'To\'langan davr', 'p' => 'Faqat pullik toifalar uchun: u yerdagi birinchi tasdiqlangan partiyadan boshlab :months oy bepul, keyin oyiga :price :currency. Etiketka va termoqog\'oz uchun kerak emas.'],
    ],

    'pages' => [
        'dashboard' => ['t' => 'Umumiy ko\'rinish', 'p' => [
            'Partiyalaringizdan nechtasi e\'londa, tekshiruvda, qoralamada yoki tuzatish kerak, va oxirgi yangilanganlari.',
            '"Tuzatish kerak" bilan qaytgan partiyada sabab yozilgan: tuzating va qayta yuboring.',
            'Chapdagi menyu: har bir toifa undagi partiyalaringizni va yangisini qo\'shish formasini ochadi.',
        ]],
        'welcome' => ['t' => 'Boshlash', 'p' => [
            'Avval Kompaniya sahifasini to\'ldiring: kabinetning qolgan qismi shundan keyin ochiladi.',
            'Keyin birinchi partiyangizni o\'z toifasiga qo\'shing. Etiketka va termoqog\'oz bepul.',
            'Narx so\'rovlari sahifasida Telegramni ulang — xaridor so\'rovlari darhol keladi.',
        ]],
        'company' => ['t' => 'Kompaniya', 'p' => [
            'INN: "Ma\'lumot olish" ni bosing — nom, manzil va QQS holati davlat reyestridan keladi. U yerda topilgan kompaniya darhol tasdiqlanadi.',
            'Kontaktlar: xaridorlar har bir partiya bilan mobil telefoningiz, shahar va manzilni ko\'radi.',
            'Brend: etiketka, qog\'oz va ribbonlarda ishlab chiqaruvchi tanlanmagan bo\'lsa, ishlab chiqaruvchi sifatida ko\'rsatiladi.',
            'Logotip va o\'z Telegram botingiz kompaniya tasdiqlangach ochiladi. Bot sizga Telegramda o\'z ulgurji do\'koningizni beradi.',
        ]],
        'listings' => ['t' => 'Partiyalaringiz', 'p' => [
            'Miqdor va narxni ro\'yxatning o\'zida o\'zgartiring, Mavjud / Tugagan ni almashtiring: tekshiruv kerak emas.',
            'Etiketka va termoqog\'ozda partiya muddati qachon tugashi ko\'rsatiladi; tugashidan oldin uzaytiring.',
            'O\'ngdagi formani to\'ldirayotganda ro\'yxat xuddi shu qiymatli partiyalaringizni ko\'rsatadi: bir partiyani ikki marta qo\'yish o\'rniga mavjudini yangilang.',
            '🏷 Quti yorliqlari: etiketka, qog\'oz yoki ribbon partiyasining har bir qutisi uchun 58 × 40 mm yorliq chop eting (partiya №, N / M quti, qutida nima borligi, QR kod) va Stockdagi qutilarga yopishtiring.',
        ]],
        'form' => ['t' => 'Partiya qo\'shish', 'p' => [
            '1 Bu nima: mahsulotni aniqlaydigan qiymatlar. Etiketkada mavjud mahsulotni tanlang yoki yangisini tasvirlang; o\'ngdagi chizma kiritganingizga ergashadi.',
            '2 Tafsilotlar: vtulka, o\'ram, ishlov, ishlab chiqaruvchi va boshqa partiya qiymatlari.',
            '3 Miqdor va narx: birlik narxi majburiy; rulonli mahsulotlarda boshqa birliklar narxi uchun qadoqni kiriting.',
            '4 Tekshirish va yuborish: qanday sotasiz, xaridor ko\'radigan nom va partiya qancha vaqt ko\'rsatiladi. Tekshiruvga yuboring yoki qoralama saqlang.',
        ]],
        'quotes' => ['t' => 'So\'rovlar', 'p' => [
            'Har bir so\'rov bitta partiyaga: miqdor, xaridor kontaktlari va qayerdan kelgani (sayt, LabelStock bot, o\'z botingiz).',
            '"Ishda" ga, keyin "Kelishildi" yoki "Bekor qilindi" ga o\'tkazing. Ochiq so\'rovlar har 5 kunda Telegramda eslatiladi.',
            'Har bir login uchun bir marta "Telegramni ulash" ni bosing: so\'rovlar chatga "Javob berildi" tugmasi bilan keladi.',
        ]],
    ],
];
