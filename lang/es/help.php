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
            'summary' => 'La primera pantalla del panel: cambios recientes, velocidad del sitio y los mosaicos de los módulos.',
            'about' => 'El escritorio reúne lo que merece un vistazo cada día. Cada módulo puede añadir su propio mosaico, y cada mosaico lleva a la sección de la que trata. Lo que muestra un mosaico depende de lo que sus roles le permiten ver.',
            'steps' => [
                'Elija una sección en el menú de la izquierda para empezar a trabajar.',
                'Elija el sitio en la cabecera: las listas y los mosaicos muestran los registros de ese sitio.',
            ],
            'related' => ['activity', 'modules'],
        ],
        'sites' => [
            'summary' => 'Los sitios que gestiona este panel, cada uno con su dominio o carpeta y sus propios idiomas.',
            'about' => 'Un solo panel y una sola base de datos pueden servir a muchos sitios. Un sitio se reconoce por su dominio (shop.example.com) o por una carpeta dentro de él (example.com/shop/). Los registros de la mayoría de los módulos pertenecen a un sitio; elija en la cabecera el sitio con el que trabaja.',
            'steps' => [
                'Abra el primer sitio y compruebe su dirección y su nombre.',
                'Añada otro sitio cuando lo necesite, con su propio dominio o carpeta.',
                'En «Administradores», asigne a cada administrador los sitios en los que puede trabajar.',
            ],
            'empty' => 'Aquí aparecen los sitios de esta instalación. Siempre hay al menos uno.',
            'related' => ['languages', 'users'],
        ],
        'languages' => [
            'summary' => 'Los idiomas en los que se escribe el contenido. El idioma del propio panel se elige en la cabecera.',
            'about' => 'Cada campo traducible de un registro tiene un valor en cada uno de estos idiomas, y el sitio tiene una versión en cada uno. Un idioma es el predeterminado: un campo que queda vacío en otro idioma muestra el valor del idioma predeterminado.',
            'steps' => [
                'Compruebe el idioma predeterminado.',
                'Añada los idiomas que leen sus visitantes.',
                'Abra un registro y cambie el idioma encima del formulario para rellenar su traducción.',
            ],
            'empty' => 'Aquí aparecen los idiomas de contenido. Añada el primero: el sitio necesita al menos uno.',
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#content-languages-and-sites',
        ],
        'users' => [
            'summary' => 'Las personas que entran en este panel, con sus roles y los sitios que pueden abrir.',
            'about' => 'Un administrador recibe sus permisos a través de roles: un rol indica qué secciones ve y qué puede hacer en ellas. Un superadmin puede hacerlo todo. Además, cada administrador puede limitarse a algunos de los sitios.',
            'steps' => [
                'Cree primero los roles, si los incluidos no bastan.',
                'Añada un administrador con una dirección de correo y un rol.',
                'Limítelo a algunos sitios, si no debe ver los demás.',
            ],
            'empty' => 'Aquí aparecen los administradores. Añada uno por cada persona que trabaje en el panel.',
            'related' => ['roles', 'sites', 'api-tokens'],
        ],
        'roles' => [
            'summary' => 'Conjuntos de permisos: qué secciones ve un rol y si puede crear, editar y eliminar en ellas.',
            'about' => 'Un rol se asigna a administradores. Para cada sección abre por separado ver, crear, editar y eliminar, además de los permisos propios de la sección, como moderar reseñas. Un administrador con varios roles tiene los permisos de todos ellos.',
            'steps' => [
                'Cree un rol con el nombre de un puesto, como «Editor» o «Gerente».',
                'Marque las secciones que abre y lo que puede hacer en cada una.',
                'Asigne el rol a los administradores en «Administradores».',
            ],
            'empty' => 'Aquí aparecen los roles. Cree uno por cada tipo de trabajo en el panel.',
            'related' => ['users'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#permissions',
        ],
        'api-tokens' => [
            'summary' => 'Claves para programas y asistentes de IA que leen o cambian el contenido a través de la API.',
            'about' => 'Un token abre la API en /api/v1 y la dirección MCP para asistentes de IA. Solo puede leer o escribir las secciones que usted elija, y nunca más que su propietario. El token se muestra una sola vez, al crearlo.',
            'steps' => [
                'Cree un token y elija las secciones que puede leer o escribir.',
                'Ponga una fecha de caducidad, si el programa solo lo necesita durante un tiempo.',
                'Copie el token enseguida: no se vuelve a mostrar.',
            ],
            'empty' => 'Aquí aparecen sus tokens de API. Cree uno para cada programa o asistente.',
            'related' => ['users', 'roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#api-tokens',
        ],
        'activity' => [
            'summary' => 'Quién cambió qué y cuándo, en cada sección, con los valores antiguos y los nuevos.',
            'about' => 'Cada creación, cambio, eliminación y restauración queda registrada aquí, con quién la hizo y desde dónde: el panel, la API, una importación o un comando. Cada entrada enumera los campos que cambiaron, cómo eran y cómo son ahora.',
            'steps' => [
                'Filtre por módulo, administrador o fechas para encontrar un cambio.',
                'Abra el registro desde su entrada para verlo tal como está ahora.',
                'Recupere un registro eliminado desde la «Papelera».',
            ],
            'empty' => 'Los cambios aparecen aquí en cuanto alguien guarda un registro.',
            'related' => ['trash'],
            'guide' => 'https://atrium.alve-soft.com/docs/history',
        ],
        'trash' => [
            'summary' => 'Registros eliminados, guardados aquí para poder recuperarlos.',
            'about' => 'Un registro eliminado en una sección llega primero aquí. «Restaurar» lo devuelve a su sitio; «Eliminar definitivamente» lo borra junto con sus archivos y versiones, y eso no se puede deshacer. El sitio puede borrar por sí mismo los registros antiguos de aquí al cabo de unos días.',
            'steps' => [
                'Busque el registro por su módulo.',
                'Restáurelo, o elimínelo definitivamente si ya no hace falta.',
            ],
            'empty' => 'Aquí aparecen los registros eliminados en cualquier sección.',
            'related' => ['activity'],
            'guide' => 'https://atrium.alve-soft.com/docs/history#trash',
        ],
        'map-settings' => [
            'summary' => 'Qué mapa muestra el sitio (OpenStreetMap, Yandex o Google) y sus claves, para cada sitio.',
            'about' => 'Los campos de mapa de los formularios, los mapas de las páginas de registros y el bloque de mapa del constructor de sitios usan el proveedor elegido aquí. OpenStreetMap no necesita clave; Yandex Maps y Google Maps necesitan la clave de su cuenta.',
            'steps' => [
                'Elija el sitio en la cabecera.',
                'Elija el proveedor y pegue su clave, si la necesita.',
                'Guarde y abra una página con un mapa para comprobarlo.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/maps',
        ],
        'modules' => [
            'summary' => 'Los módulos instalados: actívelos o desactívelos y cambie sus ajustes.',
            'about' => 'Un módulo es un paquete que añade secciones al panel y páginas al sitio, como «Noticias» o «Reseñas». Al desactivarlo se ocultan sus secciones y páginas, pero se conservan sus registros y ajustes. Los ajustes de un módulo se abren desde su fila.',
            'steps' => [
                'Abra los ajustes de un módulo desde su fila.',
                'Desactive los módulos que el sitio no usa, para que el menú sea corto.',
            ],
            'related' => ['roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules',
        ],
        'cache' => [
            'summary' => 'Cómo de bien funciona la caché y cuánto contiene; vacíela para un módulo, un sitio o entera.',
            'about' => 'El sitio guarda copias listas de registros y listas para que las páginas se abran rápido. Al guardar se vacía exactamente lo que cambió, así que vaciarla a mano rara vez hace falta: tras un despliegue o cuando una página muestra algo antiguo.',
            'steps' => [
                'Mire la tasa de aciertos: cuanto más alta, más rápido es el sitio.',
                'Vacíe un módulo o un sitio en lugar de todo.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/cache',
        ],
        'filemanager' => [
            'summary' => 'Todas las imágenes y archivos subidos al panel, para encontrarlos y volver a usarlos.',
            'about' => 'Los archivos subidos en cualquier formulario llegan aquí, ordenados en colecciones. Un archivo elegido aquí va a un campo de otro registro sin subirse dos veces. Quite un archivo solo cuando ningún registro lo use ya: el registro que lo use perderá su imagen.',
            'steps' => [
                'Suba archivos, o filtre por imágenes y documentos para encontrar uno.',
                'Busque por nombre para encontrar un archivo que subió antes.',
            ],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#files-and-images',
        ],
    ],
];
