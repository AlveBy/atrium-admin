<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => 'Dashboard',

    'greeting' => [
        'morning' => 'Guten Morgen, :name',
        'afternoon' => 'Guten Tag, :name',
        'evening' => 'Guten Abend, :name',
    ],

    'first_steps' => [
        'title' => 'Erste Schritte',
        'count' => ':title · :done von :total',
        'left' => 'Noch :count Schritt|Noch :count Schritte',
        'lead' => 'Jeder dauert nur ein paar Minuten.',
        'progress' => ':done von :total Schritten erledigt',
        'done' => 'Erledigt',
        'do' => 'Erledigen',
        'do_step' => 'Erledigen: :step',
        'hide' => 'Tipps ausblenden',
        'steps' => [
            'site_domain' => 'Eigene Domain verbinden',
            'site_statistics' => 'Besucherstatistik einrichten',
            'search_engines' => 'Website bei Suchmaschinen bestätigen',
            'second_admin' => 'Weiteren Administrator einladen',
        ],
    ],

    'recent_changes' => [
        'title' => 'Zuletzt bearbeitet',
        'empty' => 'Noch nichts bearbeitet. Hier erscheinen die Einträge, die Sie und andere ändern.',
        'you' => 'Sie',
        'system' => 'das System',
        'untitled' => 'Ohne Titel',
    ],

    'site_speed' => [
        'title' => 'Website-Geschwindigkeit',
        'no_data' => 'keine Daten',
        'unit' => 's',
        'bands' => [
            'very_fast' => 'Sehr schnell',
            'fast' => 'Schnell',
            'not_fast' => 'Nicht schnell',
            'slow' => 'Langsam',
            'very_slow' => 'Sehr langsam',
        ],
        'samples_note' => 'Median aus :samples Messungen in :days Tagen',
        'no_samples' => 'noch keine Messungen – die Werte erscheinen nach den ersten Besuchen der Website',
    ],

    'performance' => [
        'title' => 'Leistungsmonitor',
        'details' => 'Details',
        'collapse' => 'Einklappen',
        'caption' => 'Aktueller Wert',
        'unit' => 'Seiten pro Sekunde',
        'pending' => 'Der Wert erscheint nach den ersten Besuchen der Website',
        'note' => 'durchschnittliche Generierungszeit :seconds s · :pages Seiten in :days Tagen',
        'slowest_title' => 'Aufwendigste Seiten',
        'slowest_row' => ':ms ms · :hits',
    ],

    'recent' => [
        'title' => 'Neueste Einträge',
        'empty' => 'Noch keine Einträge.',
        'all' => 'Alle Einträge',
    ],
];
