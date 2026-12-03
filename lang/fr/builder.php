<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

return [
    'title' => 'Éditeur de page : :title',
    'open' => 'Ouvrir l’éditeur de page',
    'back' => 'Retour au formulaire',
    'save_draft' => 'Enregistrer le brouillon',
    'publish' => 'Publier',
    'failed' => 'L’opération a échoué. Vérifiez la connexion et réessayez.',
    'leave' => 'Les modifications ne sont pas enregistrées. Quitter l’éditeur et les perdre ?',
    'stale' => 'La page publiée a changé après le début de ce brouillon. La publication demandera confirmation avant de remplacer ces changements.',
    'hidden' => 'Cette page est désactivée : la publier ne l’affiche pas sur le site.',
    'palette' => 'Blocs',
    'palette_hint' => 'Faites glisser un bloc dans une colonne, ou appuyez dessus pour le placer après la sélection.',
    'add_type' => 'Ajouter un bloc : :type',
    'column_full' => 'Il n’y a plus de place pour un autre bloc ici.',
    'structure' => 'Structure de la page',
    'drop_here' => 'Glissez un bloc ici',
    'has_error' => 'Erreur',
    'not_drawn' => 'Pas encore visible sur la page',
    'settings' => 'Réglages',
    'nothing_selected' => 'Sélectionnez une section, une colonne ou un bloc pour modifier ses réglages.',
    'move_to' => 'Déplacer vers la colonne',
    'move' => 'Déplacer',
    'status' => [
        'published' => 'Publiée',
        'unsaved' => 'Modifications non enregistrées',
        'draft' => 'Brouillon enregistré le :date, non publié',
        'draft_by' => 'Brouillon enregistré le :date par :author, non publié',
    ],
    'notices' => [
        'draft' => 'Le brouillon est enregistré. Le site affiche la page publiée.',
        'publish' => 'Publiée.',
        'discard' => 'Les modifications sont abandonnées.',
        'version' => 'La version est ouverte dans l’éditeur. Publiez-la pour qu’elle apparaisse sur le site.',
    ],
    'discard' => [
        'button' => 'Abandonner les modifications',
        'title' => 'Abandonner les modifications ?',
        'question' => 'Le brouillon et les modifications non enregistrées sont supprimés ; l’éditeur revient à la page publiée.',
    ],
    'conflicts' => [
        'draft' => 'Quelqu’un a enregistré ou supprimé le brouillon de cette page après son ouverture.',
        'published' => 'La page publiée a changé après le début de cette modification.',
    ],
    'conflict' => [
        'title' => 'La page a été modifiée ailleurs',
        'hint' => 'Charger la page plus récente supprime vos modifications non enregistrées. Continuer remplace les autres modifications par les vôtres.',
        'reload' => 'Charger la page plus récente',
        'force' => 'Continuer quand même',
    ],
    'versions' => [
        'button' => 'Versions',
        'title' => 'Versions précédentes de la page',
        'hint' => 'Ouvrir une version ne change rien sur le site tant que vous ne la publiez pas.',
        'replaces' => 'Ouvrir une version remplace vos modifications non enregistrées.',
        'open' => 'Ouvrir dans l’éditeur',
        'current' => 'publiée actuellement',
    ],
    'view' => [
        'label' => 'Affichage',
        'canvas' => 'Canevas',
        'outline' => 'Structure',
    ],
    'preview' => [
        'title' => 'Aperçu',
        'updating' => 'Actualisation…',
        'hint' => 'Cliquez sur la page pour en sélectionner une partie.',
        'failed' => 'L’aperçu n’a pas pu être affiché.',
        'selected' => 'Sélection : :place',
    ],
    'screens' => [
        'label' => 'Largeur d’écran',
        'on' => [
            'desktop' => 'Sur ordinateur',
            'tablet' => 'Sur tablette',
            'phone' => 'Sur téléphone',
        ],
        'hint' => [
            'desktop' => 'Les tablettes et les téléphones suivent ces réglages tant qu’ils n’ont pas les leurs.',
            'tablet' => 'Pour les écrans jusqu’à 1024 pixels de large. Ce qui n’est pas défini suit l’ordinateur ; les téléphones suivent ces réglages.',
            'phone' => 'Pour les écrans jusqu’à 640 pixels de large. Ce qui n’est pas défini suit la tablette et l’ordinateur. Une colonne occupe toute la largeur tant que sa largeur n’est pas définie ici.',
        ],
        'every' => 'Sur tous les écrans',
        'inherit' => 'Non défini : :value',
        'as_structure' => 'Comme dans la structure',
        'order_hint' => 'Ne déplace l’élément qu’à l’écran. Le clavier et les lecteurs d’écran gardent l’ordre de la structure.',
        'hidden' => 'Masqué sur cet écran',
    ],
    'templates' => [
        'title' => 'Commencer la page',
        'hint' => 'Une page vide ou un modèle prêt. Le modèle est copié dans la page : remplacez ses textes et ses images par les vôtres.',
        'empty' => 'Vide',
        'empty_hint' => 'Ajoutez vous-même les sections et les blocs.',
        'copying' => 'Copie du modèle…',
        'unknown' => 'Ce modèle n’est plus disponible. Rechargez la page.',
    ],
    'sections' => [
        'open' => 'Section prête',
        'title' => 'Sections prêtes',
        'hint' => 'La section est copiée dans la page sous forme de sections et de blocs ordinaires : remplacez ses textes et ses images par les vôtres. Elle prend les couleurs et les polices du site.',
        'search' => 'Rechercher',
        'where' => 'Emplacement',
        'top' => 'En haut de la page',
        'after' => 'Après la section :number',
        'end' => 'À la fin de la page',
        'categories' => 'Catégories',
        'all' => 'Toutes',
        'found' => ':count section|:count sections',
        'nothing' => 'Aucune section ne correspond à la recherche.',
        'copying' => 'Copie de la section…',
        'full' => 'La page a déjà le nombre maximal de sections.',
        'unknown' => 'Cette section n’est plus disponible. Rechargez la page.',
    ],
    'said' => [
        'added' => 'Ajouté : :place',
        'moved' => 'Déplacé, désormais : :place',
        'removed' => 'Supprimé : :place',
        'template' => 'Modèle ajouté : :place',
        'section' => 'Section ajoutée : :place',
    ],
    'count' => [
        'sections' => ':count section|:count sections',
        'blocks' => ':count bloc|:count blocs',
        'empty' => 'La page n’a pas encore de blocs.',
    ],
];
