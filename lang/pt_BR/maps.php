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
    'failed' => 'O mapa não carregou.',
    'description' => 'Os mapas do painel e do site: de quem são e as chaves para usá-los.',
    'provider' => 'Provedor de mapas',
    'provider_hint' => 'O OpenStreetMap não precisa de chave. Yandex e Google são usados quando a chave está informada aqui ou no .env; sem ela, o OpenStreetMap é exibido.',
    'yandex_api_key' => 'Chave de API do Yandex Maps',
    'google_api_key' => 'Chave de API do Google Maps',
    'key_hint' => 'Guardada com criptografia. Um campo vazio mantém a chave salva. Limite a chave aos seus domínios no console do provedor.',
    'providers' => [
        'osm' => 'OpenStreetMap',
        'yandex' => 'Yandex Maps',
        'google' => 'Google Maps',
    ],
];
