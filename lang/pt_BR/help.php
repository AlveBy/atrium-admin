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
            'summary' => 'A primeira tela do painel: alterações recentes, velocidade do site e os blocos dos módulos.',
            'about' => 'O painel reúne o que vale a pena olhar todos os dias. Cada módulo pode adicionar um bloco próprio, e cada bloco leva à seção de que trata. O que um bloco mostra depende do que os seus papéis permitem ver.',
            'steps' => [
                'Escolha uma seção no menu à esquerda para começar a trabalhar.',
                'Escolha o site no cabeçalho: listas e blocos mostram os registros desse site.',
            ],
            'related' => ['activity', 'modules'],
        ],
        'sites' => [
            'summary' => 'Os sites que este painel gerencia, cada um com seu domínio ou pasta e seus próprios idiomas.',
            'about' => 'Um painel e um banco de dados podem atender vários sites. Um site é reconhecido pelo domínio (shop.example.com) ou por uma pasta dentro dele (example.com/shop/). Os registros da maioria dos módulos pertencem a um site; escolha no cabeçalho o site em que você trabalha.',
            'steps' => [
                'Abra o primeiro site e confira o endereço e o nome.',
                'Adicione outro site quando precisar, com seu próprio domínio ou pasta.',
                'Em “Administradores”, defina os sites em que cada administrador pode trabalhar.',
            ],
            'empty' => 'Os sites desta instalação aparecem aqui. Sempre há pelo menos um.',
            'related' => ['languages', 'users'],
        ],
        'languages' => [
            'summary' => 'Os idiomas em que o conteúdo é escrito. O idioma do próprio painel é escolhido no cabeçalho.',
            'about' => 'Cada campo traduzível de um registro tem um valor em cada um destes idiomas, e o site tem uma versão em cada um. Um idioma é o padrão: um campo deixado vazio em outro idioma mostra o valor do idioma padrão.',
            'steps' => [
                'Confira o idioma padrão.',
                'Adicione os idiomas que os seus visitantes leem.',
                'Abra um registro e troque o idioma acima do formulário para preencher a tradução.',
            ],
            'empty' => 'Os idiomas de conteúdo aparecem aqui. Adicione o primeiro: o site precisa de pelo menos um.',
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#content-languages-and-sites',
        ],
        'users' => [
            'summary' => 'As pessoas que entram neste painel, com seus papéis e os sites que podem abrir.',
            'about' => 'Um administrador recebe permissões por meio de papéis: um papel diz quais seções ele vê e o que pode fazer nelas. Um superadmin pode fazer tudo. Cada administrador também pode ser limitado a alguns sites.',
            'steps' => [
                'Crie primeiro os papéis, se os que vêm prontos não bastarem.',
                'Adicione um administrador com um endereço de e-mail e um papel.',
                'Limite-o a alguns sites, se ele não deve ver os outros.',
            ],
            'empty' => 'Os administradores aparecem aqui. Adicione um para cada pessoa que trabalha no painel.',
            'related' => ['roles', 'sites', 'api-tokens'],
        ],
        'roles' => [
            'summary' => 'Conjuntos de permissões: quais seções um papel vê e se pode criar, editar e excluir nelas.',
            'about' => 'Um papel é dado a administradores. Para cada seção, ele libera separadamente ver, criar, editar e excluir, além das permissões próprias da seção, como moderar avaliações. Um administrador com vários papéis tem as permissões de todos eles.',
            'steps' => [
                'Crie um papel com o nome de uma função, como Editor ou Gerente.',
                'Marque as seções que ele libera e o que pode fazer em cada uma.',
                'Dê o papel aos administradores em “Administradores”.',
            ],
            'empty' => 'Os papéis aparecem aqui. Crie um para cada tipo de função no painel.',
            'related' => ['users'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#permissions',
        ],
        'api-tokens' => [
            'summary' => 'Chaves para programas e assistentes de IA que leem ou alteram o conteúdo pela API.',
            'about' => 'Um token dá acesso à API em /api/v1 e ao endereço MCP para assistentes de IA. Ele pode ler ou gravar apenas as seções que você escolher, e nunca mais do que o seu dono pode. O token é mostrado uma única vez, quando é criado.',
            'steps' => [
                'Crie um token e escolha as seções que ele pode ler ou gravar.',
                'Defina uma data de validade, se o programa só precisar dele por um tempo.',
                'Copie o token na hora: ele não é mostrado de novo.',
            ],
            'empty' => 'Os seus tokens de API aparecem aqui. Crie um para cada programa ou assistente.',
            'related' => ['users', 'roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#api-tokens',
        ],
        'activity' => [
            'summary' => 'Quem mudou o quê e quando, em todas as seções, com os valores antigos e os novos.',
            'about' => 'Toda criação, alteração, exclusão e restauração é registrada aqui, com quem fez e de onde: o painel, a API, uma importação ou um comando. Cada entrada lista os campos que mudaram, como eram e como estão agora.',
            'steps' => [
                'Filtre por módulo, administrador ou datas para encontrar uma alteração.',
                'Abra o registro a partir da entrada para vê-lo como está agora.',
                'Recupere um registro excluído na “Lixeira”.',
            ],
            'empty' => 'As alterações aparecem aqui assim que alguém salva um registro.',
            'related' => ['trash'],
            'guide' => 'https://atrium.alve-soft.com/docs/history',
        ],
        'trash' => [
            'summary' => 'Registros excluídos, guardados aqui para que possam ser recuperados.',
            'about' => 'Um registro excluído em uma seção vem primeiro para cá. “Restaurar” o devolve para onde estava; “Excluir definitivamente” o remove com seus arquivos e versões, e isso não pode ser desfeito. O site pode excluir sozinho os registros antigos daqui depois de alguns dias.',
            'steps' => [
                'Encontre o registro pelo módulo.',
                'Restaure-o, ou exclua-o definitivamente se não for necessário.',
            ],
            'empty' => 'Os registros excluídos em qualquer seção aparecem aqui.',
            'related' => ['activity'],
            'guide' => 'https://atrium.alve-soft.com/docs/history#trash',
        ],
        'map-settings' => [
            'summary' => 'Qual mapa o site mostra (OpenStreetMap, Yandex ou Google) e suas chaves, para cada site.',
            'about' => 'Os campos de mapa nos formulários, os mapas nas páginas dos registros e o bloco de mapa do construtor do site usam o provedor escolhido aqui. O OpenStreetMap não precisa de chave; o Yandex Maps e o Google Maps precisam da chave da sua conta.',
            'steps' => [
                'Escolha o site no cabeçalho.',
                'Escolha o provedor e cole a chave dele, se precisar de uma.',
                'Salve e abra uma página com mapa para conferir.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/maps',
        ],
        'modules' => [
            'summary' => 'Os módulos instalados: desative-os ou ative-os e altere as configurações deles.',
            'about' => 'Um módulo é um pacote que adiciona seções ao painel e páginas ao site, como Notícias ou Avaliações. Desativar um módulo esconde suas seções e páginas, mas mantém seus registros e configurações. As configurações de um módulo se abrem na linha dele.',
            'steps' => [
                'Abra as configurações de um módulo na linha dele.',
                'Desative um módulo que o site não usa, para deixar o menu curto.',
            ],
            'related' => ['roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules',
        ],
        'cache' => [
            'summary' => 'Como o cache está funcionando e quanto guarda; limpe-o para um módulo, um site ou tudo.',
            'about' => 'O site guarda cópias prontas de registros e listas, para que as páginas abram rápido. Cada salvamento limpa exatamente o que mudou, então limpar à mão raramente é necessário: depois de um deploy, ou quando uma página mostra algo desatualizado.',
            'steps' => [
                'Veja a taxa de acerto: quanto mais alta, mais rápido o site.',
                'Limpe um módulo ou um site em vez de tudo.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/cache',
        ],
        'filemanager' => [
            'summary' => 'Todas as imagens e arquivos enviados ao painel, para encontrá-los e usá-los de novo.',
            'about' => 'Os arquivos enviados em qualquer formulário vêm para cá, organizados em coleções. Um arquivo escolhido aqui vai para o campo de outro registro sem ser enviado duas vezes. Remova um arquivo só quando nenhum registro o usar mais: um registro que o usa perderá a imagem.',
            'steps' => [
                'Envie arquivos, ou filtre por imagens e documentos para encontrar um.',
                'Pesquise pelo nome para encontrar um arquivo enviado antes.',
            ],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#files-and-images',
        ],
    ],
];
