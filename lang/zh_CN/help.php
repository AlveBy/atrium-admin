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
            'summary' => '面板的首屏：最近的更改、网站速度和各模块的磁贴。',
            'about' => '仪表盘汇集了每天值得查看的信息。每个模块都可以添加自己的磁贴，点击磁贴即可进入相应的栏目。磁贴显示什么内容，取决于您的角色允许您查看的范围。',
            'steps' => [
                '在左侧菜单中选择一个栏目，开始工作。',
                '在页头选择网站：列表和磁贴会显示该网站的记录。',
            ],
            'related' => ['activity', 'modules'],
        ],
        'sites' => [
            'summary' => '此面板运行的网站，每个网站都有自己的域名或文件夹，以及自己的语言。',
            'about' => '一个面板、一个数据库可以服务多个网站。网站通过域名（shop.example.com）或域名下的文件夹（example.com/shop/）来区分。大多数模块的记录都属于某一个网站；请在页头选择您要处理的网站。',
            'steps' => [
                '打开第一个网站，检查它的地址和名称。',
                '需要时再添加一个网站，并为它设置自己的域名或文件夹。',
                '在“管理员”中为每位管理员指定可以处理的网站。',
            ],
            'empty' => '此安装中的网站会显示在这里，至少总有一个。',
            'related' => ['languages', 'users'],
        ],
        'languages' => [
            'summary' => '撰写内容所用的语言。面板本身的语言在页头选择。',
            'about' => '记录中每个可翻译的字段在这些语言中各有一个值，网站也为每种语言提供一个版本。其中一种语言是默认语言：在其他语言中留空的字段会显示默认语言的值。',
            'steps' => [
                '检查默认语言。',
                '添加访客使用的语言。',
                '打开一条记录，切换表单上方的语言来填写译文。',
            ],
            'empty' => '内容语言会显示在这里。请添加第一种语言：网站至少需要一种。',
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#content-languages-and-sites',
        ],
        'users' => [
            'summary' => '登录此面板的人员，以及他们的角色和可以打开的网站。',
            'about' => '管理员的权限来自角色：角色规定了他们能看到哪些栏目，以及在其中可以做什么。超级管理员可以做任何事。还可以把每位管理员限制在部分网站上。',
            'steps' => [
                '如果内置角色不够用，请先创建角色。',
                '添加管理员，填写电子邮件地址并指定角色。',
                '如果不应让他们看到其他网站，就把他们限制在部分网站上。',
            ],
            'empty' => '管理员会显示在这里。请为每位在面板中工作的人添加一个。',
            'related' => ['roles', 'sites', 'api-tokens'],
        ],
        'roles' => [
            'summary' => '权限集合：角色能看到哪些栏目，以及能否在其中创建、编辑和删除。',
            'about' => '角色分配给管理员。对每个栏目，可以分别开放查看、创建、编辑和删除，以及栏目自身的权限，例如审核评价。拥有多个角色的管理员同时拥有所有这些角色的权限。',
            'steps' => [
                '按职务命名并创建角色，例如“编辑”或“经理”。',
                '勾选它开放的栏目，以及在每个栏目中可以做的操作。',
                '在“管理员”中把角色分配给管理员。',
            ],
            'empty' => '角色会显示在这里。请为面板中的每种职务创建一个。',
            'related' => ['users'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#permissions',
        ],
        'api-tokens' => [
            'summary' => '供程序和 AI 助手通过 API 读取或修改内容的密钥。',
            'about' => '令牌可以打开 /api/v1 上的 API，以及供 AI 助手使用的 MCP 地址。它只能读写您选定的栏目，且权限绝不会超过其所有者。令牌只在创建时显示一次。',
            'steps' => [
                '创建令牌，并选择它可以读取或写入的栏目。',
                '如果程序只是暂时需要，请设置到期日期。',
                '请立即复制令牌：它不会再次显示。',
            ],
            'empty' => '您的 API 令牌会显示在这里。请为每个程序或助手创建一个。',
            'related' => ['users', 'roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#api-tokens',
        ],
        'activity' => [
            'summary' => '各栏目中谁在何时更改了什么，以及更改前后的值。',
            'about' => '每一次创建、更改、删除和恢复都会记录在这里，并注明操作人和来源：面板、API、导入或命令。每条记录都列出了更改的字段、原来的值和现在的值。',
            'steps' => [
                '按模块、管理员或日期筛选，找到某次更改。',
                '从记录中打开对应条目，查看它现在的样子。',
                '从“回收站”找回已删除的记录。',
            ],
            'empty' => '一旦有人保存记录，更改就会显示在这里。',
            'related' => ['trash'],
            'guide' => 'https://atrium.alve-soft.com/docs/history',
        ],
        'trash' => [
            'summary' => '已删除的记录，保存在这里以便找回。',
            'about' => '在栏目中删除的记录会先进入这里。“恢复”会把它放回原处；“永久删除”会连同其文件和版本一起删除，且无法撤销。网站可能会在若干天后自动删除这里的旧记录。',
            'steps' => [
                '按模块查找记录。',
                '恢复它；如果不再需要，就永久删除。',
            ],
            'empty' => '在任何栏目中删除的记录都会显示在这里。',
            'related' => ['activity'],
            'guide' => 'https://atrium.alve-soft.com/docs/history#trash',
        ],
        'map-settings' => [
            'summary' => '为每个网站设置显示哪种地图（OpenStreetMap、Yandex 或 Google）及其密钥。',
            'about' => '表单中的地图字段、记录页面上的地图以及网站构建器的地图区块，都使用这里选择的服务商。OpenStreetMap 无需密钥；Yandex Maps 和 Google Maps 需要您自己账号的密钥。',
            'steps' => [
                '在页头选择网站。',
                '选择服务商，如有需要，粘贴其密钥。',
                '保存，然后打开一个带地图的页面进行检查。',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/maps',
        ],
        'modules' => [
            'summary' => '已安装的模块：可以关闭或开启它们，并修改其设置。',
            'about' => '模块是为面板添加栏目、为网站添加页面的软件包，例如新闻或评价。关闭模块会隐藏它的栏目和页面，但保留其记录和设置。模块的设置从它所在的行打开。',
            'steps' => [
                '从模块所在的行打开它的设置。',
                '关闭网站不使用的模块，让菜单保持简短。',
            ],
            'related' => ['roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules',
        ],
        'cache' => [
            'summary' => '缓存的效果和占用量；可以清除单个模块、单个网站或全部缓存。',
            'about' => '网站会保存记录和列表的现成副本，让页面打开得更快。保存时只会清除被更改的那部分，因此很少需要手动清除：只有在部署之后，或页面显示旧内容时才需要。',
            'steps' => [
                '查看命中率：越高，网站越快。',
                '尽量只清除一个模块或一个网站，而不是全部。',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/cache',
        ],
        'filemanager' => [
            'summary' => '上传到面板的所有图片和文件，方便查找和再次使用。',
            'about' => '在任何表单中上传的文件都会存放在这里，并按集合分类。从这里选择的文件可以直接用于其他记录的字段，无需再次上传。只有当没有任何记录再使用某个文件时才删除它：正在使用它的记录会失去图片。',
            'steps' => [
                '上传文件，或按图片和文档筛选来查找文件。',
                '按名称搜索以前上传过的文件。',
            ],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#files-and-images',
        ],
    ],
];
