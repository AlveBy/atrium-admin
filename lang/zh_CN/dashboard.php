<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => '仪表板',

    'greeting' => [
        'morning' => '早上好，:name',
        'afternoon' => '下午好，:name',
        'evening' => '晚上好，:name',
    ],

    'first_steps' => [
        'title' => '入门步骤',
        'count' => ':title · :done / :total',
        'left' => '还剩 :count 步',
        'lead' => '每一步只需几分钟。',
        'progress' => '已完成 :done / :total 步',
        'done' => '已完成',
        'do' => '去完成',
        'do_step' => '去完成：:step',
        'hide' => '隐藏提示',
        'steps' => [
            'site_domain' => '绑定网站自己的域名',
            'site_statistics' => '接入访问统计',
            'search_engines' => '在搜索引擎中验证网站',
            'second_admin' => '邀请另一位管理员',
        ],
    ],

    'recent_changes' => [
        'title' => '最近编辑',
        'empty' => '还没有任何编辑。您和其他人修改的记录会显示在这里。',
        'you' => '您',
        'system' => '系统',
        'untitled' => '无标题',
    ],

    'site_speed' => [
        'title' => '网站速度',
        'no_data' => '无数据',
        'unit' => '秒',
        'bands' => [
            'very_fast' => '非常快',
            'fast' => '快',
            'not_fast' => '一般',
            'slow' => '慢',
            'very_slow' => '非常慢',
        ],
        'samples_note' => ':days 天内 :samples 次测量的中位数',
        'no_samples' => '暂无测量数据 — 网站有访问后将显示数值',
    ],

    'performance' => [
        'title' => '性能监视器',
        'details' => '详细信息',
        'collapse' => '收起',
        'caption' => '当前得分',
        'unit' => '页/秒',
        'pending' => '网站有访问后将显示得分',
        'note' => '平均生成时间 :seconds 秒 · :days 天内 :pages 个页面',
        'slowest_title' => '最慢的页面',
        'slowest_row' => ':ms ms · :hits',
    ],

    'recent' => [
        'title' => '最近的条目',
        'empty' => '暂无条目。',
        'all' => '所有条目',
    ],
];
