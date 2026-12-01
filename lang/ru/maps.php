<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

/*
 * Карты: экран их настроек и карты на сайте.
 */
return [
    'title' => 'Карты',
    'map' => 'Карта',
    'failed' => 'Карта не загрузилась.',
    'description' => 'Карты панели и сайта: чьи они и ключи для них.',
    'provider' => 'Провайдер карт',
    'provider_hint' => 'OpenStreetMap не требует ключа. Яндекс и Google используются, когда их ключ задан здесь или в .env; без ключа показывается OpenStreetMap.',
    'yandex_api_key' => 'Ключ API Яндекс Карт',
    'google_api_key' => 'Ключ API Google Maps',
    'key_hint' => 'Хранится в зашифрованном виде. Пустое поле оставляет сохранённый ключ. Ограничьте ключ своими доменами в кабинете провайдера.',
    'providers' => [
        'osm' => 'OpenStreetMap',
        'yandex' => 'Яндекс Карты',
        'google' => 'Google Maps',
    ],
];
