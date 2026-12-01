<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => 'Cartes',
    'map' => 'Carte',
    'failed' => 'La carte ne s’est pas chargée.',
    'description' => 'Les cartes du panneau et du site : leur fournisseur et ses clés.',
    'provider' => 'Fournisseur de cartes',
    'provider_hint' => 'OpenStreetMap ne demande aucune clé. Yandex et Google sont utilisés quand leur clé est saisie ici ou dans .env ; sans clé, OpenStreetMap s’affiche.',
    'yandex_api_key' => 'Clé API Yandex Maps',
    'google_api_key' => 'Clé API Google Maps',
    'key_hint' => 'Conservée chiffrée. Un champ vide garde la clé enregistrée. Limitez la clé à vos domaines dans la console du fournisseur.',
    'providers' => [
        'osm' => 'OpenStreetMap',
        'yandex' => 'Yandex Maps',
        'google' => 'Google Maps',
    ],
];
