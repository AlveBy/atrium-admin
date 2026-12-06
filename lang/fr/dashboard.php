<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => 'Tableau de bord',

    'greeting' => [
        'morning' => 'Bonjour, :name',
        'afternoon' => 'Bonjour, :name',
        'evening' => 'Bonsoir, :name',
    ],

    'first_steps' => [
        'title' => 'Premiers pas',
        'count' => ':title · :done sur :total',
        'left' => 'Encore :count étape|Encore :count étapes',
        'lead' => 'Chacune prend quelques minutes.',
        'progress' => ':done étapes sur :total faites',
        'done' => 'Fait',
        'do' => 'Faire',
        'do_step' => 'Faire : :step',
        'hide' => 'Masquer les conseils',
        'steps' => [
            'site_domain' => 'Connecter un domaine à vous',
            'site_statistics' => 'Connecter les statistiques de visites',
            'search_engines' => 'Valider le site auprès des moteurs de recherche',
            'second_admin' => 'Inviter un autre administrateur',
        ],
    ],

    'recent_changes' => [
        'title' => 'Modifié récemment',
        'empty' => 'Rien n\'a encore été modifié. Les fiches que vous et les autres modifiez apparaîtront ici.',
        'you' => 'vous',
        'system' => 'le système',
        'untitled' => 'Sans titre',
    ],

    'site_speed' => [
        'title' => 'Vitesse du site',
        'no_data' => 'aucune donnée',
        'unit' => 's',
        'bands' => [
            'very_fast' => 'Très rapide',
            'fast' => 'Rapide',
            'not_fast' => 'Peu rapide',
            'slow' => 'Lent',
            'very_slow' => 'Très lent',
        ],
        'samples_note' => 'médiane de :samples mesures sur :days jours',
        'no_samples' => 'aucune mesure pour l\'instant — les chiffres apparaîtront après les premières visites du site',
    ],

    'performance' => [
        'title' => 'Moniteur de performances',
        'details' => 'Détails',
        'collapse' => 'Réduire',
        'caption' => 'Score actuel',
        'unit' => 'pages par seconde',
        'pending' => 'Le score apparaîtra après les premières visites du site',
        'note' => 'temps de génération moyen :seconds s · :pages pages sur :days jours',
        'slowest_title' => 'Pages les plus lourdes',
        'slowest_row' => ':ms ms · :hits',
    ],

    'recent' => [
        'title' => 'Éléments récents',
        'empty' => 'Aucun élément pour l\'instant.',
        'all' => 'Tous les éléments',
    ],
];
