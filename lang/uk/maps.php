<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => 'Карти',
    'map' => 'Карта',
    'failed' => 'Карта не завантажилася.',
    'description' => 'Карти панелі та сайту: чиї вони та ключі до них.',
    'provider' => 'Провайдер карт',
    'provider_hint' => 'OpenStreetMap не потребує ключа. Яндекс і Google використовуються, коли їхній ключ задано тут або в .env; без ключа показується OpenStreetMap.',
    'yandex_api_key' => 'Ключ API Яндекс Карт',
    'google_api_key' => 'Ключ API Google Maps',
    'key_hint' => 'Зберігається зашифрованим. Порожнє поле залишає збережений ключ. Обмежте ключ своїми доменами в кабінеті провайдера.',
    'providers' => [
        'osm' => 'OpenStreetMap',
        'yandex' => 'Яндекс Карти',
        'google' => 'Google Maps',
    ],
];
