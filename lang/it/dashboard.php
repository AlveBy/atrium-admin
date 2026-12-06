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
        'morning' => 'Buongiorno, :name',
        'afternoon' => 'Buon pomeriggio, :name',
        'evening' => 'Buonasera, :name',
    ],

    'first_steps' => [
        'title' => 'Primi passi',
        'count' => ':title · :done di :total',
        'left' => 'Manca :count passo|Mancano :count passi',
        'lead' => 'Ognuno richiede un paio di minuti.',
        'progress' => ':done passi su :total fatti',
        'done' => 'Fatto',
        'do' => 'Fai ora',
        'do_step' => 'Fai ora: :step',
        'hide' => 'Nascondi i suggerimenti',
        'steps' => [
            'site_domain' => 'Collega un dominio tuo',
            'site_statistics' => 'Collega le statistiche delle visite',
            'search_engines' => 'Verifica il sito nei motori di ricerca',
            'second_admin' => 'Invita un altro amministratore',
        ],
    ],

    'recent_changes' => [
        'title' => 'Modificati di recente',
        'empty' => 'Non è ancora stato modificato nulla. Qui compariranno i record che cambiate tu e gli altri.',
        'you' => 'tu',
        'system' => 'il sistema',
        'untitled' => 'Senza titolo',
    ],

    'site_speed' => [
        'title' => 'Velocità del sito',
        'no_data' => 'nessun dato',
        'unit' => 's',
        'bands' => [
            'very_fast' => 'Molto veloce',
            'fast' => 'Veloce',
            'not_fast' => 'Poco veloce',
            'slow' => 'Lento',
            'very_slow' => 'Molto lento',
        ],
        'samples_note' => 'mediana di :samples misurazioni in :days giorni',
        'no_samples' => 'ancora nessuna misurazione — i valori compariranno dopo le prime visite al sito',
    ],

    'performance' => [
        'title' => 'Monitor delle prestazioni',
        'details' => 'Dettagli',
        'collapse' => 'Comprimi',
        'caption' => 'Punteggio attuale',
        'unit' => 'pagine al secondo',
        'pending' => 'Il punteggio comparirà dopo le prime visite al sito',
        'note' => 'tempo medio di generazione :seconds s · :pages pagine in :days giorni',
        'slowest_title' => 'Pagine più pesanti',
        'slowest_row' => ':ms ms · :hits',
    ],

    'recent' => [
        'title' => 'Elementi recenti',
        'empty' => 'Ancora nessun elemento.',
        'all' => 'Tutti gli elementi',
    ],
];
