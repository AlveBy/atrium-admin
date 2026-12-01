<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => 'Karten',
    'map' => 'Karte',
    'failed' => 'Die Karte wurde nicht geladen.',
    'description' => 'Die Karten des Verwaltungsbereichs und der Website: von wem sie stammen und die Schlüssel dafür.',
    'provider' => 'Kartenanbieter',
    'provider_hint' => 'OpenStreetMap braucht keinen Schlüssel. Yandex und Google werden verwendet, wenn ihr Schlüssel hier oder in .env eingetragen ist; ohne Schlüssel wird OpenStreetMap angezeigt.',
    'yandex_api_key' => 'API-Schlüssel für Yandex Maps',
    'google_api_key' => 'API-Schlüssel für Google Maps',
    'key_hint' => 'Wird verschlüsselt gespeichert. Ein leeres Feld behält den gespeicherten Schlüssel. Beschränken Sie den Schlüssel in der Konsole des Anbieters auf Ihre Domains.',
    'providers' => [
        'osm' => 'OpenStreetMap',
        'yandex' => 'Yandex Maps',
        'google' => 'Google Maps',
    ],
];
