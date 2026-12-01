<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => 'Mapy',
    'map' => 'Mapa',
    'failed' => 'Mapa się nie wczytała.',
    'description' => 'Mapy panelu i strony: czyje są i klucze do nich.',
    'provider' => 'Dostawca map',
    'provider_hint' => 'OpenStreetMap nie wymaga klucza. Yandex i Google są używane, gdy ich klucz jest podany tutaj lub w .env; bez klucza wyświetla się OpenStreetMap.',
    'yandex_api_key' => 'Klucz API Yandex Maps',
    'google_api_key' => 'Klucz API Google Maps',
    'key_hint' => 'Przechowywany w postaci zaszyfrowanej. Puste pole zachowuje zapisany klucz. Ogranicz klucz do swoich domen w konsoli dostawcy.',
    'providers' => [
        'osm' => 'OpenStreetMap',
        'yandex' => 'Yandex Maps',
        'google' => 'Google Maps',
    ],
];
