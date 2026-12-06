<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => 'Escritorio',

    'greeting' => [
        'morning' => 'Buenos días, :name',
        'afternoon' => 'Buenas tardes, :name',
        'evening' => 'Buenas noches, :name',
    ],

    'first_steps' => [
        'title' => 'Primeros pasos',
        'count' => ':title · :done de :total',
        'left' => 'Queda :count paso|Quedan :count pasos',
        'lead' => 'Cada uno lleva un par de minutos.',
        'progress' => ':done de :total pasos hechos',
        'done' => 'Hecho',
        'do' => 'Hacerlo',
        'do_step' => 'Hacerlo: :step',
        'hide' => 'Ocultar consejos',
        'steps' => [
            'site_domain' => 'Conectar un dominio propio',
            'site_statistics' => 'Conectar las estadísticas de visitas',
            'search_engines' => 'Verificar el sitio en los buscadores',
            'second_admin' => 'Invitar a otro administrador',
        ],
    ],

    'recent_changes' => [
        'title' => 'Editado recientemente',
        'empty' => 'Aún no se ha editado nada. Aquí aparecerán los registros que cambien usted y otros.',
        'you' => 'usted',
        'system' => 'el sistema',
        'untitled' => 'Sin título',
    ],

    'site_speed' => [
        'title' => 'Velocidad del sitio',
        'no_data' => 'sin datos',
        'unit' => 's',
        'bands' => [
            'very_fast' => 'Muy rápido',
            'fast' => 'Rápido',
            'not_fast' => 'Poco rápido',
            'slow' => 'Lento',
            'very_slow' => 'Muy lento',
        ],
        'samples_note' => 'mediana de :samples mediciones en :days días',
        'no_samples' => 'todavía no hay mediciones; las cifras aparecerán tras las primeras visitas al sitio',
    ],

    'performance' => [
        'title' => 'Monitor de rendimiento',
        'details' => 'Detalles',
        'collapse' => 'Contraer',
        'caption' => 'Puntuación actual',
        'unit' => 'páginas por segundo',
        'pending' => 'La puntuación aparecerá tras las primeras visitas al sitio',
        'note' => 'tiempo medio de generación :seconds s · :pages páginas en :days días',
        'slowest_title' => 'Páginas más pesadas',
        'slowest_row' => ':ms ms · :hits',
    ],

    'recent' => [
        'title' => 'Elementos recientes',
        'empty' => 'Todavía no hay elementos.',
        'all' => 'Todos los elementos',
    ],
];
