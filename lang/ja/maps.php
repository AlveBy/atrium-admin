<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => '地図',
    'map' => '地図',
    'failed' => '地図を読み込めませんでした。',
    'description' => '管理パネルとサイトの地図: 提供元とそのキー。',
    'provider' => '地図の提供元',
    'provider_hint' => 'OpenStreetMap はキーが不要です。Yandex と Google は、キーをここか .env に設定した場合に使われます。キーがなければ OpenStreetMap が表示されます。',
    'yandex_api_key' => 'Yandex Maps の API キー',
    'google_api_key' => 'Google Maps の API キー',
    'key_hint' => '暗号化して保存されます。空欄の場合は保存済みのキーを保持します。提供元の管理画面で、キーを自分のドメインに制限してください。',
    'providers' => [
        'osm' => 'OpenStreetMap',
        'yandex' => 'Yandex Maps',
        'google' => 'Google Maps',
    ],
];
