<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

/*
 * Dashboard page and its gadgets.
 */
return [
    'title' => 'Dashboard',

    'greeting' => [
        'morning' => 'Good morning, :name',
        'afternoon' => 'Good afternoon, :name',
        'evening' => 'Good evening, :name',
    ],

    'first_steps' => [
        'title' => 'First steps',
        'count' => ':title · :done of :total',
        'left' => ':count step left|:count steps left',
        'lead' => 'Each one takes a couple of minutes.',
        'progress' => ':done of :total steps done',
        'done' => 'Done',
        'do' => 'Do it',
        'do_step' => 'Do it: :step',
        'hide' => 'Hide tips',
        'steps' => [
            'site_domain' => "Connect the site's own domain",
            'site_statistics' => 'Connect visitor statistics',
            'search_engines' => 'Confirm the site in search engines',
            'second_admin' => 'Invite another administrator',
        ],
    ],

    'recent_changes' => [
        'title' => 'Recently edited',
        'empty' => 'Nothing has been edited yet. Records you and others change will show up here.',
        'you' => 'you',
        'system' => 'the system',
        'untitled' => 'Untitled',
    ],

    'site_speed' => [
        'title' => 'Site speed',
        'no_data' => 'no data',
        'unit' => 's',
        'bands' => [
            'very_fast' => 'Very fast',
            'fast' => 'Fast',
            'not_fast' => 'Not fast',
            'slow' => 'Slow',
            'very_slow' => 'Very slow',
        ],
        'samples_note' => 'median of :samples measurements over :days days',
        'no_samples' => 'no measurements yet — the numbers will appear after the first visits to the site',
    ],

    'performance' => [
        'title' => 'Performance monitor',
        'details' => 'Details',
        'collapse' => 'Collapse',
        'caption' => 'Current score',
        'unit' => 'pages per second',
        'pending' => 'The score will appear after the first visits to the site',
        'note' => 'average generation time :seconds s · :pages pages over :days days',
        'slowest_title' => 'Heaviest pages',
        'slowest_row' => ':ms ms · :hits',
    ],

    'recent' => [
        'title' => 'Recent items',
        'empty' => 'No items yet.',
        'all' => 'All items',
    ],
];
