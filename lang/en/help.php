<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

/*
 * The built-in help of the panel's own pages (see docs/module-help.md).
 */
return [
    'guide' => 'https://atrium.alve-soft.com/docs',

    'pages' => [
        'dashboard' => [
            'summary' => 'The first screen of the panel: recent changes, site speed and the tiles of the modules.',
            'about' => 'The dashboard gathers what is worth a look every day. Each module may add a tile of its own, and every tile leads to the section it is about. What a tile shows depends on what your roles let you see.',
            'steps' => [
                'Pick a section in the menu on the left to start working.',
                'Choose the site in the header: lists and tiles show that site\'s records.',
            ],
            'related' => ['activity', 'modules'],
        ],
        'sites' => [
            'summary' => 'The sites this panel runs, each with its domain or folder and its own languages.',
            'about' => 'One panel and one database can serve many sites. A site is picked by its domain (shop.example.com) or by a folder on it (example.com/shop/). Records of most modules belong to one site; choose the site you work on in the header.',
            'steps' => [
                'Open the first site and check its address and name.',
                'Add another site when you need one, with its own domain or folder.',
                'Give each administrator the sites they may work on, in Administrators.',
            ],
            'empty' => 'The sites of this installation appear here. There is always at least one.',
            'related' => ['languages', 'users'],
        ],
        'languages' => [
            'summary' => 'The languages the content is written in. The language of the panel itself is chosen in the header.',
            'about' => 'Every translatable field of a record has a value in each of these languages, and the site has a version in each. One language is the default: a field left empty in another language shows its value from the default one.',
            'steps' => [
                'Check the default language.',
                'Add the languages your visitors read.',
                'Open a record and switch the language above the form to fill in its translation.',
            ],
            'empty' => 'The content languages appear here. Add the first one: the site needs at least one.',
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#content-languages-and-sites',
        ],
        'users' => [
            'summary' => 'The people who sign in to this panel, with their roles and the sites they may open.',
            'about' => 'An administrator gets rights from roles: a role says which sections they see and what they may do there. A superadmin may do everything. Each administrator may also be limited to some of the sites.',
            'steps' => [
                'Create the roles first, if the built-in ones are not enough.',
                'Add an administrator with an email address and a role.',
                'Limit them to some sites, if they should not see the others.',
            ],
            'empty' => 'Administrators appear here. Add one for each person who works in the panel.',
            'related' => ['roles', 'sites', 'api-tokens'],
        ],
        'roles' => [
            'summary' => 'Sets of rights: which sections a role sees and whether it may create, edit and delete there.',
            'about' => 'A role is given to administrators. For each section it opens viewing, creating, editing and deleting separately, plus the section\'s own rights, such as moderating reviews. An administrator with several roles has the rights of all of them.',
            'steps' => [
                'Create a role named after a job, such as Editor or Manager.',
                'Tick the sections it opens and what it may do in each.',
                'Give the role to administrators in Administrators.',
            ],
            'empty' => 'Roles appear here. Create one for each kind of job in the panel.',
            'related' => ['users'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#permissions',
        ],
        'api-tokens' => [
            'summary' => 'Keys for programs and AI assistants that read or change the content through the API.',
            'about' => 'A token opens the API at /api/v1 and the MCP address for AI assistants. It may read or write only the sections you pick, and never more than its owner may. The token is shown once, when it is made.',
            'steps' => [
                'Create a token and pick the sections it may read or write.',
                'Set an expiry date, if the program needs it only for a while.',
                'Copy the token at once: it is not shown again.',
            ],
            'empty' => 'Your API tokens appear here. Create one for each program or assistant.',
            'related' => ['users', 'roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#api-tokens',
        ],
        'activity' => [
            'summary' => 'Who changed what and when, in every section, with the old and the new values.',
            'about' => 'Every create, change, delete and restore is written here, with who did it and from where: the panel, the API, an import or a command. Each entry lists the fields that changed, what they were and what they are now.',
            'steps' => [
                'Filter by module, administrator or dates to find a change.',
                'Open the record from its entry to see it as it is now.',
                'Bring a deleted record back from the Trash.',
            ],
            'empty' => 'Changes appear here as soon as someone saves a record.',
            'related' => ['trash'],
            'guide' => 'https://atrium.alve-soft.com/docs/history',
        ],
        'trash' => [
            'summary' => 'Deleted records, kept here so they can be brought back.',
            'about' => 'A record deleted in a section goes here first. Restore puts it back where it was; Delete for good removes it with its files and versions, and that cannot be undone. The site may delete old records here by itself after some days.',
            'steps' => [
                'Find the record by its module.',
                'Restore it, or delete it for good if it is not needed.',
            ],
            'empty' => 'Records deleted in any section appear here.',
            'related' => ['activity'],
            'guide' => 'https://atrium.alve-soft.com/docs/history#trash',
        ],
        'map-settings' => [
            'summary' => 'Which map the site shows (OpenStreetMap, Yandex or Google) and its keys, for each site.',
            'about' => 'Map fields in forms, the maps on record pages and the map block of the site builder all use the provider chosen here. OpenStreetMap needs no key; Yandex Maps and Google Maps need the key of your account.',
            'steps' => [
                'Choose the site in the header.',
                'Pick the provider and paste its key, if it needs one.',
                'Save, and open a page with a map to check it.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/maps',
        ],
        'modules' => [
            'summary' => 'The installed modules: switch them off or on, and change their settings.',
            'about' => 'A module is a package that adds sections to the panel and pages to the site, such as News or Reviews. Switching one off hides its sections and pages but keeps its records and settings. Settings of a module are opened from its row.',
            'steps' => [
                'Open the settings of a module from its row.',
                'Switch off a module the site does not use, to keep the menu short.',
            ],
            'related' => ['roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules',
        ],
        'cache' => [
            'summary' => 'How well the cache works and how much it holds; clear it for one module, one site or all.',
            'about' => 'The site keeps ready copies of records and lists, so pages open fast. A save clears exactly what it changed, so clearing by hand is rarely needed: after a deploy, or when a page shows something old.',
            'steps' => [
                'Look at the hit rate: the higher, the faster the site.',
                'Clear one module or one site rather than everything.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/cache',
        ],
        'filemanager' => [
            'summary' => 'Every picture and file uploaded to the panel, to find it and use it again.',
            'about' => 'Files uploaded in any form land here, sorted into collections. A file chosen from here goes into a field of another record without being uploaded twice. Remove a file only when no record uses it any more: a record that does will lose its picture.',
            'steps' => [
                'Upload files, or filter by images and documents to find one.',
                'Search by name to find a file you uploaded before.',
            ],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#files-and-images',
        ],
    ],
];
