<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

/*
 * The maps: their settings screen and the maps of the site.
 */
return [
    'title' => 'Maps',
    'map' => 'Map',
    'failed' => 'The map did not load.',
    'description' => 'The maps of the panel and of the site: whose they are, and the keys for them.',
    'provider' => 'Map provider',
    'provider_hint' => 'OpenStreetMap needs no key. Yandex and Google are used when their key is set here or in .env; without one OpenStreetMap is shown.',
    'yandex_api_key' => 'Yandex Maps API key',
    'google_api_key' => 'Google Maps API key',
    'key_hint' => 'Kept encrypted. An empty field keeps the saved key. Limit the key to your domains in the provider\'s console.',
    'providers' => [
        'osm' => 'OpenStreetMap',
        'yandex' => 'Yandex Maps',
        'google' => 'Google Maps',
    ],
];
