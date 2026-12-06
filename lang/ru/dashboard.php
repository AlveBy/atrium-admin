<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

/*
 * Dashboard page and its gadgets.
 */
return [
    'title' => 'Рабочий стол',

    'greeting' => [
        'morning' => 'Доброе утро, :name',
        'afternoon' => 'Добрый день, :name',
        'evening' => 'Добрый вечер, :name',
    ],

    'first_steps' => [
        'title' => 'Первые шаги',
        'count' => ':title · :done из :total',
        'left' => 'Остался :count шаг|Осталось :count шага|Осталось :count шагов',
        'lead' => 'Каждый займёт пару минут.',
        'progress' => 'Сделано шагов: :done из :total',
        'done' => 'Сделано',
        'do' => 'Сделать',
        'do_step' => 'Сделать: :step',
        'hide' => 'Скрыть подсказки',
        'steps' => [
            'site_domain' => 'Подключить свой домен',
            'site_statistics' => 'Подключить статистику посещений',
            'search_engines' => 'Подтвердить сайт в поисковых системах',
            'second_admin' => 'Пригласить ещё одного администратора',
        ],
    ],

    'recent_changes' => [
        'title' => 'Недавно правили',
        'empty' => 'Пока ничего не правили. Здесь появятся записи, которые меняете вы и коллеги.',
        'you' => 'вы',
        'system' => 'система',
        'untitled' => 'Без названия',
    ],

    'site_speed' => [
        'title' => 'Скорость сайта',
        'no_data' => 'нет данных',
        'unit' => 'Сек.',
        'bands' => [
            'very_fast' => 'Очень быстро',
            'fast' => 'Быстро',
            'not_fast' => 'Не быстро',
            'slow' => 'Медленно',
            'very_slow' => 'Очень медленно',
        ],
        'samples_note' => 'медиана по :samples замерам за :days дней',
        'no_samples' => 'замеров пока нет — числа появятся после первых заходов на сайт',
    ],

    'performance' => [
        'title' => 'Монитор производительности',
        'details' => 'Подробнее',
        'collapse' => 'Свернуть',
        'caption' => 'Текущая оценка',
        'unit' => 'страниц в секунду',
        'pending' => 'Оценка появится после первых заходов на сайт',
        'note' => 'среднее время генерации :seconds сек · :pages страниц за :days дней',
        'slowest_title' => 'Самые тяжёлые страницы',
        'slowest_row' => ':ms мс · :hits',
    ],

    'recent' => [
        'title' => 'Последние записи',
        'empty' => 'Записей пока нет.',
        'all' => 'Все записи',
    ],
];
