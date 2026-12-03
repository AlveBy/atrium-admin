<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

/*
 * The built-in help of the panel's own pages (see docs/module-help.md).
 */
return [
    'guide' => 'https://atrium.alve-soft.com/docs',

    'pages' => [
        'dashboard' => [
            'summary' => 'Panelning birinchi ekrani: soʻnggi oʻzgarishlar, sayt tezligi va modullar plitkalari.',
            'about' => 'Boshqaruv panelida har kuni koʻrib turishga arziydigan narsalar jamlangan. Har bir modul oʻz plitkasini qoʻshishi mumkin, har bir plitka oʻz boʻlimiga olib boradi. Plitkada nima koʻrinishi rollaringiz nimani koʻrishga ruxsat berishiga bogʻliq.',
            'steps' => [
                'Ishni boshlash uchun chapdagi menyudan boʻlimni tanlang.',
                'Sarlavhada saytni tanlang: roʻyxatlar va plitkalar oʻsha saytning yozuvlarini koʻrsatadi.',
            ],
            'related' => ['activity', 'modules'],
        ],
        'sites' => [
            'summary' => 'Bu panel boshqaradigan saytlar, har birining oʻz domeni yoki papkasi va oʻz tillari bor.',
            'about' => 'Bitta panel va bitta maʼlumotlar bazasi koʻp saytga xizmat qila oladi. Sayt domeni (shop.example.com) yoki undagi papka (example.com/shop/) orqali aniqlanadi. Koʻpchilik modullarning yozuvlari bitta saytga tegishli; ishlayotgan saytingizni sarlavhada tanlang.',
            'steps' => [
                'Birinchi saytni oching va uning manzili hamda nomini tekshiring.',
                'Kerak boʻlganda oʻz domeni yoki papkasi bilan yana bir sayt qoʻshing.',
                '«Administratorlar» boʻlimida har bir administratorga ishlashi mumkin boʻlgan saytlarni bering.',
            ],
            'empty' => 'Bu oʻrnatishning saytlari shu yerda koʻrinadi. Kamida bittasi doim bor.',
            'related' => ['languages', 'users'],
        ],
        'languages' => [
            'summary' => 'Kontent yoziladigan tillar. Panelning oʻz tili sarlavhada tanlanadi.',
            'about' => 'Yozuvning har bir tarjima qilinadigan maydoni shu tillarning har birida qiymatga ega, saytning ham har bir tilda versiyasi bor. Bitta til asosiy: boshqa tilda boʻsh qolgan maydon asosiy tildagi qiymatini koʻrsatadi.',
            'steps' => [
                'Asosiy tilni tekshiring.',
                'Tashrif buyuruvchilaringiz oʻqiydigan tillarni qoʻshing.',
                'Tarjimani toʻldirish uchun yozuvni oching va forma ustidagi tilni almashtiring.',
            ],
            'empty' => 'Kontent tillari shu yerda koʻrinadi. Birinchisini qoʻshing: saytga kamida bittasi kerak.',
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#content-languages-and-sites',
        ],
        'users' => [
            'summary' => 'Bu panelga kiradigan odamlar, ularning rollari va ularga ochiq saytlar.',
            'about' => 'Administrator huquqlarni rollardan oladi: rol qaysi boʻlimlarni koʻrishi va ularda nima qila olishini belgilaydi. Superadministratorga hamma narsa mumkin. Har bir administratorni saytlarning bir qismi bilan cheklash ham mumkin.',
            'steps' => [
                'Oʻrnatilgan rollar yetmasa, avval rollarni yarating.',
                'Elektron pochta manzili va roli bilan administrator qoʻshing.',
                'Boshqa saytlarni koʻrmasligi kerak boʻlsa, uni ayrim saytlar bilan cheklang.',
            ],
            'empty' => 'Administratorlar shu yerda koʻrinadi. Panelda ishlaydigan har bir kishi uchun bittadan qoʻshing.',
            'related' => ['roles', 'sites', 'api-tokens'],
        ],
        'roles' => [
            'summary' => 'Huquqlar toʻplamlari: rol qaysi boʻlimlarni koʻradi va ularda yaratish, tahrirlash va oʻchirish mumkinmi.',
            'about' => 'Rol administratorlarga beriladi. Har bir boʻlim uchun u koʻrish, yaratish, tahrirlash va oʻchirishni alohida ochadi, shuningdek boʻlimning oʻz huquqlarini, masalan sharhlarni moderatsiya qilishni. Bir nechta roli bor administrator ularning barchasining huquqlariga ega.',
            'steps' => [
                'Ish nomi bilan rol yarating, masalan «Muharrir» yoki «Menejer».',
                'U ochadigan boʻlimlarni va har birida nima qilish mumkinligini belgilang.',
                'Rolni «Administratorlar» boʻlimida administratorlarga bering.',
            ],
            'empty' => 'Rollar shu yerda koʻrinadi. Paneldagi har bir ish turi uchun bittadan yarating.',
            'related' => ['users'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#permissions',
        ],
        'api-tokens' => [
            'summary' => 'Kontentni API orqali oʻqiydigan yoki oʻzgartiradigan dasturlar va SI yordamchilari uchun kalitlar.',
            'about' => 'Token /api/v1 manzilidagi API va SI yordamchilari uchun MCP manzilini ochadi. U faqat siz tanlagan boʻlimlarni oʻqishi yoki yozishi mumkin va hech qachon egasiga ruxsat etilganidan koʻproq qila olmaydi. Token faqat bir marta, yaratilganda koʻrsatiladi.',
            'steps' => [
                'Token yarating va u oʻqishi yoki oʻzgartirishi mumkin boʻlgan boʻlimlarni tanlang.',
                'Dastur faqat vaqtincha kerak boʻlsa, amal qilish muddatini belgilang.',
                'Tokenni darhol nusxalab oling: u qayta koʻrsatilmaydi.',
            ],
            'empty' => 'API tokenlaringiz shu yerda koʻrinadi. Har bir dastur yoki yordamchi uchun bittadan yarating.',
            'related' => ['users', 'roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#api-tokens',
        ],
        'activity' => [
            'summary' => 'Barcha boʻlimlarda kim, nimani va qachon oʻzgartirgani, eski va yangi qiymatlari bilan.',
            'about' => 'Bu yerga har bir yaratish, oʻzgartirish, oʻchirish va tiklash yoziladi: kim qilgani va qayerdan — paneldan, API orqali, import yoki buyruq bilan. Har bir yozuvda oʻzgargan maydonlar, ular avval qanday boʻlgani va hozir qandayligi koʻrsatiladi.',
            'steps' => [
                'Oʻzgarishni topish uchun modul, administrator yoki sanalar boʻyicha filtrlang.',
                'Yozuvning hozir qandayligini koʻrish uchun uni havola orqali oching.',
                'Oʻchirilgan yozuvni «Savat»dan qaytaring.',
            ],
            'empty' => 'Kimdir yozuvni saqlashi bilanoq oʻzgarishlar shu yerda paydo boʻladi.',
            'related' => ['trash'],
            'guide' => 'https://atrium.alve-soft.com/docs/history',
        ],
        'trash' => [
            'summary' => 'Oʻchirilgan yozuvlar: ularni qaytarish mumkin boʻlishi uchun shu yerda saqlanadi.',
            'about' => 'Boʻlimda oʻchirilgan yozuv avval shu yerga tushadi. «Tiklash» uni joyiga qaytaradi; «Butunlay oʻchirish» uni fayllari va versiyalari bilan birga oʻchiradi va buni bekor qilib boʻlmaydi. Sayt eski yozuvlarni bir necha kundan keyin oʻzi oʻchirishi mumkin.',
            'steps' => [
                'Yozuvni uning moduli boʻyicha toping.',
                'Uni tiklang yoki kerak boʻlmasa butunlay oʻchiring.',
            ],
            'empty' => 'Istalgan boʻlimda oʻchirilgan yozuvlar shu yerda koʻrinadi.',
            'related' => ['activity'],
            'guide' => 'https://atrium.alve-soft.com/docs/history#trash',
        ],
        'map-settings' => [
            'summary' => 'Sayt qaysi xaritani koʻrsatadi (OpenStreetMap, Yandex yoki Google) va uning kalitlari, har bir sayt uchun.',
            'about' => 'Formalardagi xarita maydonlari, yozuv sahifalaridagi xaritalar va sayt konstruktoridagi xarita bloki shu yerda tanlangan provayderdan foydalanadi. OpenStreetMap uchun kalit kerak emas; Yandex Maps va Google Maps uchun akkauntingiz kaliti kerak.',
            'steps' => [
                'Sarlavhada saytni tanlang.',
                'Provayderni tanlang va kerak boʻlsa uning kalitini qoʻying.',
                'Saqlang va tekshirish uchun xaritasi bor sahifani oching.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/maps',
        ],
        'modules' => [
            'summary' => 'Oʻrnatilgan modullar: ularni yoqing yoki oʻchiring va sozlamalarini oʻzgartiring.',
            'about' => 'Modul — panelga boʻlimlar va saytga sahifalar qoʻshadigan paket, masalan «Yangiliklar» yoki «Sharhlar». Oʻchirilgan modul oʻz boʻlimlari va sahifalarini yashiradi, lekin yozuvlari va sozlamalarini saqlaydi. Modul sozlamalari uning qatoridan ochiladi.',
            'steps' => [
                'Modul sozlamalarini uning qatoridan oching.',
                'Menyu qisqa boʻlishi uchun sayt foydalanmaydigan modulni oʻchiring.',
            ],
            'related' => ['roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules',
        ],
        'cache' => [
            'summary' => 'Kesh qanchalik yaxshi ishlaydi va unda qancha narsa bor; bitta modul, bitta sayt yoki hammasi uchun tozalash.',
            'about' => 'Sahifalar tez ochilishi uchun sayt yozuvlar va roʻyxatlarning tayyor nusxalarini saqlaydi. Saqlash aynan oʻzgargan narsani tozalaydi, shuning uchun qoʻlda tozalash kamdan-kam kerak boʻladi: yangilanish chiqarilgandan keyin yoki sahifa eski narsani koʻrsatganda.',
            'steps' => [
                'Keshga tushish ulushiga qarang: u qancha yuqori boʻlsa, sayt shuncha tez.',
                'Hammasini emas, bitta modul yoki bitta saytni tozalang.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/cache',
        ],
        'filemanager' => [
            'summary' => 'Panelga yuklangan barcha rasmlar va fayllar, ularni topib qayta ishlatish uchun.',
            'about' => 'Istalgan formada yuklangan fayllar shu yerga toʻplamlarga ajratilgan holda tushadi. Shu yerdan tanlangan fayl boshqa yozuv maydoniga qayta yuklanmasdan qoʻyiladi. Faylni faqat uni birorta ham yozuv ishlatmay qoʻyganda oʻchiring: uni ishlatayotgan yozuv rasmini yoʻqotadi.',
            'steps' => [
                'Fayllarni yuklang yoki keraklisini topish uchun rasmlar va hujjatlar boʻyicha filtrlang.',
                'Avval yuklangan faylni nomi boʻyicha qidiring.',
            ],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#files-and-images',
        ],
    ],
];
