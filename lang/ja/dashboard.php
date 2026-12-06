<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

return [
    'title' => 'ダッシュボード',

    'greeting' => [
        'morning' => 'おはようございます、:name さん',
        'afternoon' => 'こんにちは、:name さん',
        'evening' => 'こんばんは、:name さん',
    ],

    'first_steps' => [
        'title' => 'はじめの一歩',
        'count' => ':title · :total 件中 :done 件',
        'left' => '残り :count 件',
        'lead' => 'どれも数分で終わります。',
        'progress' => ':total 件中 :done 件完了',
        'done' => '完了',
        'do' => '設定する',
        'do_step' => '設定する: :step',
        'hide' => 'ヒントを隠す',
        'steps' => [
            'site_domain' => 'サイト独自のドメインを接続する',
            'site_statistics' => 'アクセス解析を接続する',
            'search_engines' => '検索エンジンでサイトを確認する',
            'second_admin' => '別の管理者を招待する',
        ],
    ],

    'recent_changes' => [
        'title' => '最近の編集',
        'empty' => 'まだ何も編集されていません。あなたや他の人が変更したレコードがここに表示されます。',
        'you' => 'あなた',
        'system' => 'システム',
        'untitled' => '無題',
    ],

    'site_speed' => [
        'title' => 'サイトの速度',
        'no_data' => 'データなし',
        'unit' => '秒',
        'bands' => [
            'very_fast' => '非常に速い',
            'fast' => '速い',
            'not_fast' => 'やや遅い',
            'slow' => '遅い',
            'very_slow' => '非常に遅い',
        ],
        'samples_note' => ':days 日間の :samples 回の測定の中央値',
        'no_samples' => 'まだ測定データがありません — サイトへの最初のアクセス後に数値が表示されます',
    ],

    'performance' => [
        'title' => 'パフォーマンスモニター',
        'details' => '詳細',
        'collapse' => '折りたたむ',
        'caption' => '現在のスコア',
        'unit' => 'ページ/秒',
        'pending' => 'サイトへの最初のアクセス後にスコアが表示されます',
        'note' => '平均生成時間 :seconds 秒 · :days 日間で :pages ページ',
        'slowest_title' => '最も重いページ',
        'slowest_row' => ':ms ms · :hits',
    ],

    'recent' => [
        'title' => '最近の項目',
        'empty' => '項目はまだありません。',
        'all' => 'すべての項目',
    ],
];
