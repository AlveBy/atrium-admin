<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => 'Mapas',
    'map' => 'Mapa',
    'failed' => 'El mapa no se cargó.',
    'description' => 'Los mapas del panel y del sitio: de quién son y las claves para usarlos.',
    'provider' => 'Proveedor de mapas',
    'provider_hint' => 'OpenStreetMap no necesita clave. Yandex y Google se usan cuando su clave está indicada aquí o en .env; sin ella se muestra OpenStreetMap.',
    'yandex_api_key' => 'Clave API de Yandex Maps',
    'google_api_key' => 'Clave API de Google Maps',
    'key_hint' => 'Se guarda cifrada. Un campo vacío conserva la clave guardada. Limite la clave a sus dominios en la consola del proveedor.',
    'providers' => [
        'osm' => 'OpenStreetMap',
        'yandex' => 'Yandex Maps',
        'google' => 'Google Maps',
    ],
];
