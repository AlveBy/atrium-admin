<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

/*
 * The built-in help of the panel's own pages (see docs/module-help.md).
 */
return [
    'guide' => 'https://atrium.alve-soft.com/docs',

    'pages' => [
        'dashboard' => [
            'summary' => 'Le premier écran du panneau : les dernières modifications, la vitesse du site et les tuiles des modules.',
            'about' => 'Le tableau de bord rassemble ce qui mérite un coup d’œil chaque jour. Chaque module peut y ajouter sa propre tuile, et chaque tuile mène à la rubrique qu’elle concerne. Ce qu’une tuile affiche dépend de ce que vos rôles vous permettent de voir.',
            'steps' => [
                'Choisissez une rubrique dans le menu de gauche pour commencer.',
                'Choisissez le site dans l’en-tête : les listes et les tuiles affichent alors les enregistrements de ce site.',
            ],
            'related' => ['activity', 'modules'],
        ],
        'sites' => [
            'summary' => 'Les sites gérés par ce panneau, chacun avec son domaine ou son dossier et ses propres langues.',
            'about' => 'Un seul panneau et une seule base de données peuvent servir de nombreux sites. Un site est reconnu à son domaine (shop.example.com) ou à un dossier de celui-ci (example.com/shop/). Les enregistrements de la plupart des modules appartiennent à un site ; choisissez le site sur lequel vous travaillez dans l’en-tête.',
            'steps' => [
                'Ouvrez le premier site et vérifiez son adresse et son nom.',
                'Ajoutez un autre site quand vous en avez besoin, avec son propre domaine ou dossier.',
                'Dans « Administrateurs », donnez à chaque administrateur les sites sur lesquels il peut travailler.',
            ],
            'empty' => 'Les sites de cette installation apparaissent ici. Il y en a toujours au moins un.',
            'related' => ['languages', 'users'],
        ],
        'languages' => [
            'summary' => 'Les langues dans lesquelles le contenu est rédigé. La langue du panneau lui-même se choisit dans l’en-tête.',
            'about' => 'Chaque champ traduisible d’un enregistrement a une valeur dans chacune de ces langues, et le site a une version dans chacune. Une langue est la langue par défaut : un champ laissé vide dans une autre langue affiche la valeur de la langue par défaut.',
            'steps' => [
                'Vérifiez la langue par défaut.',
                'Ajoutez les langues que lisent vos visiteurs.',
                'Ouvrez un enregistrement et changez la langue au-dessus du formulaire pour remplir sa traduction.',
            ],
            'empty' => 'Les langues de contenu apparaissent ici. Ajoutez la première : le site en a besoin d’au moins une.',
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#content-languages-and-sites',
        ],
        'users' => [
            'summary' => 'Les personnes qui se connectent à ce panneau, avec leurs rôles et les sites qu’elles peuvent ouvrir.',
            'about' => 'Un administrateur reçoit ses droits par des rôles : un rôle indique quelles rubriques il voit et ce qu’il peut y faire. Un superadmin peut tout faire. Chaque administrateur peut aussi être limité à certains sites.',
            'steps' => [
                'Créez d’abord les rôles, si ceux fournis ne suffisent pas.',
                'Ajoutez un administrateur avec une adresse e-mail et un rôle.',
                'Limitez-le à certains sites, s’il ne doit pas voir les autres.',
            ],
            'empty' => 'Les administrateurs apparaissent ici. Ajoutez-en un pour chaque personne qui travaille dans le panneau.',
            'related' => ['roles', 'sites', 'api-tokens'],
        ],
        'roles' => [
            'summary' => 'Des ensembles de droits : les rubriques qu’un rôle voit et s’il peut y créer, modifier et supprimer.',
            'about' => 'Un rôle est attribué à des administrateurs. Pour chaque rubrique, il ouvre séparément la consultation, la création, la modification et la suppression, ainsi que les droits propres à la rubrique, comme la modération des avis. Un administrateur qui a plusieurs rôles a les droits de tous.',
            'steps' => [
                'Créez un rôle nommé d’après un métier, comme « Rédacteur » ou « Responsable ».',
                'Cochez les rubriques qu’il ouvre et ce qu’il peut faire dans chacune.',
                'Attribuez le rôle à des administrateurs dans « Administrateurs ».',
            ],
            'empty' => 'Les rôles apparaissent ici. Créez-en un pour chaque type de travail dans le panneau.',
            'related' => ['users'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#permissions',
        ],
        'api-tokens' => [
            'summary' => 'Des clés pour les programmes et les assistants IA qui lisent ou modifient le contenu par l’API.',
            'about' => 'Un jeton ouvre l’API à l’adresse /api/v1 et l’adresse MCP pour les assistants IA. Il ne peut lire ou écrire que les rubriques que vous choisissez, et jamais plus que son propriétaire. Le jeton n’est affiché qu’une fois, à sa création.',
            'steps' => [
                'Créez un jeton et choisissez les rubriques qu’il peut lire ou écrire.',
                'Fixez une date d’expiration, si le programme n’en a besoin que pour un temps.',
                'Copiez le jeton tout de suite : il ne sera plus affiché.',
            ],
            'empty' => 'Vos jetons API apparaissent ici. Créez-en un pour chaque programme ou assistant.',
            'related' => ['users', 'roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#api-tokens',
        ],
        'activity' => [
            'summary' => 'Qui a modifié quoi et quand, dans chaque rubrique, avec les anciennes et les nouvelles valeurs.',
            'about' => 'Chaque création, modification, suppression et restauration est consignée ici, avec son auteur et sa provenance : le panneau, l’API, un import ou une commande. Chaque entrée liste les champs modifiés, leur ancienne valeur et leur valeur actuelle.',
            'steps' => [
                'Filtrez par module, administrateur ou dates pour retrouver une modification.',
                'Ouvrez l’enregistrement depuis son entrée pour le voir tel qu’il est aujourd’hui.',
                'Récupérez un enregistrement supprimé dans la « Corbeille ».',
            ],
            'empty' => 'Les modifications apparaissent ici dès que quelqu’un enregistre un élément.',
            'related' => ['trash'],
            'guide' => 'https://atrium.alve-soft.com/docs/history',
        ],
        'trash' => [
            'summary' => 'Les enregistrements supprimés, conservés ici pour pouvoir être récupérés.',
            'about' => 'Un enregistrement supprimé dans une rubrique arrive d’abord ici. « Restaurer » le remet à sa place ; « Supprimer définitivement » l’efface avec ses fichiers et ses versions, sans retour possible. Le site peut supprimer lui-même les anciens enregistrements d’ici au bout de quelques jours.',
            'steps' => [
                'Retrouvez l’enregistrement par son module.',
                'Restaurez-le, ou supprimez-le définitivement s’il n’est plus utile.',
            ],
            'empty' => 'Les enregistrements supprimés dans n’importe quelle rubrique apparaissent ici.',
            'related' => ['activity'],
            'guide' => 'https://atrium.alve-soft.com/docs/history#trash',
        ],
        'map-settings' => [
            'summary' => 'La carte affichée par le site (OpenStreetMap, Yandex ou Google) et ses clés, pour chaque site.',
            'about' => 'Les champs de carte des formulaires, les cartes des pages d’enregistrement et le bloc carte du constructeur de site utilisent tous le fournisseur choisi ici. OpenStreetMap ne demande aucune clé ; Yandex Maps et Google Maps demandent la clé de votre compte.',
            'steps' => [
                'Choisissez le site dans l’en-tête.',
                'Choisissez le fournisseur et collez sa clé, s’il en faut une.',
                'Enregistrez, puis ouvrez une page avec une carte pour vérifier.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/maps',
        ],
        'modules' => [
            'summary' => 'Les modules installés : activez-les ou désactivez-les, et modifiez leurs réglages.',
            'about' => 'Un module est un paquet qui ajoute des rubriques au panneau et des pages au site, comme « Actualités » ou « Avis ». Un module désactivé masque ses rubriques et ses pages mais garde ses enregistrements et ses réglages. Les réglages d’un module s’ouvrent depuis sa ligne.',
            'steps' => [
                'Ouvrez les réglages d’un module depuis sa ligne.',
                'Désactivez les modules que le site n’utilise pas, pour garder un menu court.',
            ],
            'related' => ['roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules',
        ],
        'cache' => [
            'summary' => 'L’efficacité du cache et ce qu’il contient ; videz-le pour un module, un site ou entièrement.',
            'about' => 'Le site garde des copies prêtes des enregistrements et des listes pour que les pages s’ouvrent vite. Chaque sauvegarde vide exactement ce qu’elle a modifié, si bien qu’un vidage manuel est rarement nécessaire : après un déploiement, ou quand une page affiche quelque chose de périmé.',
            'steps' => [
                'Regardez le taux de succès : plus il est élevé, plus le site est rapide.',
                'Videz un module ou un site plutôt que tout.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/cache',
        ],
        'filemanager' => [
            'summary' => 'Toutes les images et tous les fichiers téléversés dans le panneau, pour les retrouver et les réutiliser.',
            'about' => 'Les fichiers téléversés dans n’importe quel formulaire arrivent ici, rangés par collections. Un fichier choisi ici va dans un champ d’un autre enregistrement sans être téléversé deux fois. Ne supprimez un fichier que lorsqu’aucun enregistrement ne l’utilise plus : celui qui l’utilise perdrait son image.',
            'steps' => [
                'Téléversez des fichiers, ou filtrez par images et documents pour en trouver un.',
                'Cherchez par nom pour retrouver un fichier téléversé auparavant.',
            ],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#files-and-images',
        ],
    ],
];
