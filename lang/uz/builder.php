<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

return [
    'title' => 'Sahifa muharriri: :title',
    'open' => 'Sahifa muharririni ochish',
    'back' => 'Shaklga qaytish',
    'save_draft' => 'Qoralamani saqlash',
    'publish' => 'Nashr qilish',
    'failed' => 'Bajarilmadi. Aloqani tekshirib, qayta urinib koʻring.',
    'leave' => 'Oʻzgarishlar saqlanmagan. Muharrirdan chiqib, ularni yoʻqotasizmi?',
    'stale' => 'Nashr qilingan sahifa bu qoralama boshlanganidan keyin oʻzgargan. Nashr qilish oʻsha oʻzgarishlarni almashtirishdan oldin soʻraydi.',
    'hidden' => 'Bu sahifa oʻchirilgan: nashr qilinsa ham saytda koʻrinmaydi.',
    'palette' => 'Bloklar',
    'palette_hint' => 'Blokni ustunga torting yoki tanlanganidan keyin qoʻyish uchun bosing.',
    'add_type' => 'Blok qoʻshish: :type',
    'column_full' => 'Bu yerda yana bir blokka joy yoʻq.',
    'structure' => 'Sahifa tuzilishi',
    'drop_here' => 'Blokni shu yerga torting',
    'has_error' => 'Xato',
    'not_drawn' => 'Sahifada hozircha koʻrinmaydi',
    'settings' => 'Sozlamalar',
    'nothing_selected' => 'Sozlamalarini oʻzgartirish uchun seksiya, ustun yoki blokni tanlang.',
    'move_to' => 'Ustunga koʻchirish',
    'move' => 'Koʻchirish',
    'status' => [
        'published' => 'Nashr qilingan',
        'unsaved' => 'Saqlanmagan oʻzgarishlar bor',
        'draft' => 'Qoralama :date saqlangan, nashr qilinmagan',
        'draft_by' => 'Qoralama :date saqlangan, muallif: :author, nashr qilinmagan',
    ],
    'notices' => [
        'draft' => 'Qoralama saqlandi. Saytda nashr qilingan sahifa qoladi.',
        'publish' => 'Nashr qilindi.',
        'discard' => 'Oʻzgarishlar bekor qilindi.',
        'version' => 'Versiya muharrirda ochildi. Saytda koʻrinishi uchun uni nashr qiling.',
    ],
    'discard' => [
        'button' => 'Oʻzgarishlarni bekor qilish',
        'title' => 'Oʻzgarishlar bekor qilinsinmi?',
        'question' => 'Qoralama va saqlanmagan oʻzgarishlar oʻchiriladi, muharrir nashr qilingan sahifaga qaytadi.',
    ],
    'conflicts' => [
        'draft' => 'Siz sahifani ochganingizdan keyin kimdir uning qoralamasini saqlagan yoki oʻchirgan.',
        'published' => 'Nashr qilingan sahifa bu tahrir boshlanganidan keyin oʻzgargan.',
    ],
    'conflict' => [
        'title' => 'Sahifa boshqa joyda oʻzgartirilgan',
        'hint' => 'Yangi sahifa yuklansa, saqlanmagan oʻzgarishlaringiz yoʻqoladi. Davom etsangiz, oʻzgarishlaringiz boshqalarnikini almashtiradi.',
        'reload' => 'Yangi sahifani yuklash',
        'force' => 'Baribir davom etish',
    ],
    'versions' => [
        'button' => 'Versiyalar',
        'title' => 'Sahifaning oldingi versiyalari',
        'hint' => 'Versiya nashr qilinmaguncha saytda hech narsa oʻzgarmaydi.',
        'replaces' => 'Versiyani ochish saqlanmagan oʻzgarishlaringizni almashtiradi.',
        'open' => 'Muharrirda ochish',
        'current' => 'hozir nashr qilingan',
    ],
    'view' => [
        'label' => 'Koʻrinish',
        'canvas' => 'Kanvas',
        'outline' => 'Tuzilish',
    ],
    'preview' => [
        'title' => 'Oldindan koʻrish',
        'updating' => 'Yangilanmoqda…',
        'hint' => 'Qismini tanlash uchun sahifani bosing.',
        'failed' => 'Oldindan koʻrishni chizib boʻlmadi.',
        'selected' => 'Tanlandi: :place',
    ],
    'screens' => [
        'label' => 'Ekran kengligi',
        'on' => [
            'desktop' => 'Kompyuterda',
            'tablet' => 'Planshetda',
            'phone' => 'Telefonda',
        ],
        'hint' => [
            'desktop' => 'Planshet va telefonlarda oʻz sozlamalari boʻlmaguncha shu sozlamalar ishlaydi.',
            'tablet' => 'Kengligi 1024 pikselgacha boʻlgan ekranlar uchun. Berilmagani kompyuterdagidek boʻladi; telefonlarda shu sozlamalar ishlaydi.',
            'phone' => 'Kengligi 640 pikselgacha boʻlgan ekranlar uchun. Berilmagani planshet va kompyuterdagidek boʻladi. Bu yerda kengligi berilmaguncha ustun butun kenglikni egallaydi.',
        ],
        'every' => 'Barcha ekranlarda',
        'inherit' => 'Berilmagan: :value',
        'as_structure' => 'Tuzilishdagidek',
        'order_hint' => 'Faqat ekrandagi oʻrnini oʻzgartiradi. Klaviatura va ekrandan oʻqish dasturlari tuzilish tartibini saqlaydi.',
        'hidden' => 'Shu ekranda yashirilgan',
    ],
    'templates' => [
        'title' => 'Sahifani boshlash',
        'hint' => 'Boʻsh sahifa yoki tayyor shablon. Shablon sahifaga nusxalanadi: matn va rasmlarini oʻzingizniki bilan almashtiring.',
        'empty' => 'Boʻsh',
        'empty_hint' => 'Boʻlim va bloklarni oʻzingiz qoʻshing.',
        'copying' => 'Shablon nusxalanmoqda…',
        'unknown' => 'Bu shablon endi mavjud emas. Sahifani qayta yuklang.',
    ],
    'sections' => [
        'open' => 'Tayyor seksiya',
        'title' => 'Tayyor seksiyalar',
        'hint' => 'Seksiya sahifaga oddiy seksiyalar va bloklar sifatida nusxalanadi: matn va rasmlarini oʻzingizniki bilan almashtiring. U saytning ranglari va shriftlarini oladi.',
        'search' => 'Qidirish',
        'where' => 'Qayerga qoʻyish',
        'top' => 'Sahifa boshiga',
        'after' => ':number-seksiyadan keyin',
        'end' => 'Sahifa oxiriga',
        'categories' => 'Turkumlar',
        'all' => 'Barchasi',
        'found' => ':count ta seksiya',
        'nothing' => 'Qidiruvga mos seksiya yoʻq.',
        'copying' => 'Seksiya nusxalanmoqda…',
        'full' => 'Sahifadagi seksiyalar soni eng koʻp chegaraga yetdi.',
        'unknown' => 'Bu seksiya endi mavjud emas. Sahifani qayta yuklang.',
    ],
    'said' => [
        'added' => 'Qoʻshildi: :place',
        'moved' => 'Koʻchirildi, endi: :place',
        'removed' => 'Oʻchirildi: :place',
        'template' => 'Shablon qoʻshildi: :place',
        'section' => 'Seksiya qoʻshildi: :place',
    ],
    'count' => [
        'sections' => ':count ta seksiya',
        'blocks' => ':count ta blok',
        'empty' => 'Sahifada hozircha blok yoʻq.',
    ],
];
