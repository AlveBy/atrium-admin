<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => 'Mappe',
    'map' => 'Mappa',
    'failed' => 'La mappa non si è caricata.',
    'description' => 'Le mappe del pannello e del sito: di chi sono e le chiavi per usarle.',
    'provider' => 'Fornitore delle mappe',
    'provider_hint' => 'OpenStreetMap non richiede una chiave. Yandex e Google si usano quando la loro chiave è indicata qui o in .env; senza chiave viene mostrata OpenStreetMap.',
    'yandex_api_key' => 'Chiave API di Yandex Maps',
    'google_api_key' => 'Chiave API di Google Maps',
    'key_hint' => 'Conservata cifrata. Un campo vuoto mantiene la chiave salvata. Limita la chiave ai tuoi domini nella console del fornitore.',
    'providers' => [
        'osm' => 'OpenStreetMap',
        'yandex' => 'Yandex Maps',
        'google' => 'Google Maps',
    ],
];
