<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => 'Painel',

    'greeting' => [
        'morning' => 'Bom dia, :name',
        'afternoon' => 'Boa tarde, :name',
        'evening' => 'Boa noite, :name',
    ],

    'first_steps' => [
        'title' => 'Primeiros passos',
        'count' => ':title · :done de :total',
        'left' => 'Falta :count passo|Faltam :count passos',
        'lead' => 'Cada um leva só alguns minutos.',
        'progress' => ':done de :total passos feitos',
        'done' => 'Feito',
        'do' => 'Fazer',
        'do_step' => 'Fazer: :step',
        'hide' => 'Ocultar dicas',
        'steps' => [
            'site_domain' => 'Conectar um domínio próprio',
            'site_statistics' => 'Conectar as estatísticas de visitas',
            'search_engines' => 'Verificar o site nos buscadores',
            'second_admin' => 'Convidar outro administrador',
        ],
    ],

    'recent_changes' => [
        'title' => 'Editados recentemente',
        'empty' => 'Nada foi editado ainda. Os registros que você e outros alterarem aparecerão aqui.',
        'you' => 'você',
        'system' => 'o sistema',
        'untitled' => 'Sem título',
    ],

    'site_speed' => [
        'title' => 'Velocidade do site',
        'no_data' => 'sem dados',
        'unit' => 's',
        'bands' => [
            'very_fast' => 'Muito rápido',
            'fast' => 'Rápido',
            'not_fast' => 'Pouco rápido',
            'slow' => 'Lento',
            'very_slow' => 'Muito lento',
        ],
        'samples_note' => 'mediana de :samples medições em :days dias',
        'no_samples' => 'ainda não há medições — os números aparecerão após as primeiras visitas ao site',
    ],

    'performance' => [
        'title' => 'Monitor de desempenho',
        'details' => 'Detalhes',
        'collapse' => 'Recolher',
        'caption' => 'Pontuação atual',
        'unit' => 'páginas por segundo',
        'pending' => 'A pontuação aparecerá após as primeiras visitas ao site',
        'note' => 'tempo médio de geração :seconds s · :pages páginas em :days dias',
        'slowest_title' => 'Páginas mais pesadas',
        'slowest_row' => ':ms ms · :hits',
    ],

    'recent' => [
        'title' => 'Itens recentes',
        'empty' => 'Nenhum item ainda.',
        'all' => 'Todos os itens',
    ],
];
