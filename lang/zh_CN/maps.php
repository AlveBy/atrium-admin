<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => '地图',
    'map' => '地图',
    'failed' => '地图未能加载。',
    'description' => '后台和网站的地图：使用哪家服务以及对应的密钥。',
    'provider' => '地图服务商',
    'provider_hint' => 'OpenStreetMap 无需密钥。在此处或 .env 中设置了密钥后才会使用 Yandex 和 Google；没有密钥时显示 OpenStreetMap。',
    'yandex_api_key' => 'Yandex Maps API 密钥',
    'google_api_key' => 'Google Maps API 密钥',
    'key_hint' => '加密保存。留空则保留已保存的密钥。请在服务商控制台中将密钥限制为您的域名。',
    'providers' => [
        'osm' => 'OpenStreetMap',
        'yandex' => 'Yandex Maps',
        'google' => 'Google Maps',
    ],
];
