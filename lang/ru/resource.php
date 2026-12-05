<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

/*
 * Generic module pages: list, create and edit forms, the data table and the
 * standard SEO fields.
 */
return [
    'created' => 'Запись успешно создана.',
    'updated' => 'Запись успешно обновлена.',
    'deleted' => 'Запись успешно удалена.',
    'cannot_delete' => 'Эту запись нельзя удалить.',
    'delete_failed' => 'Ошибка при удалении записи.',
    'add_item' => 'Добавить элемент',

    'title' => [
        'create' => 'Создать :label',
        'edit' => 'Редактировать: :title',
    ],

    'index' => [
        'total' => 'Всего записей: :count',
        'search_placeholder' => 'Поиск...',
        'search_clear' => 'Очистить поиск',
        'empty' => 'Здесь пока ничего нет.',
        'create_first' => 'Создать первую запись',
        'more' => 'Ещё',
        'nothing_found' => 'Ничего не нашлось',
        'nothing_found_for' => 'По запросу «:search» ничего нет. Проверьте написание или сбросьте поиск и фильтры.',
        'nothing_found_filters' => 'Под выбранные фильтры не подходит ни одна запись.',
        'reset' => 'Сбросить поиск и фильтры',
    ],

    'filters' => [
        'title' => 'Фильтры',
        'any' => 'Все',
        'yes' => 'Да',
        'no' => 'Нет',
        'reset' => 'Сбросить фильтры',
    ],

    'form' => [
        'breadcrumb_create' => 'Создание',
        'empty_tab' => 'Нет полей для отображения',
        'read_only' => 'Только просмотр: ваша роль позволяет смотреть эту запись, но не менять её.',
        'saving' => 'Сохраняем…',
        'unsaved' => 'Есть несохранённые правки',
        'saved' => 'Всё сохранено',
        'not_saved' => 'Не сохранено: :count ошибка|Не сохранено: :count ошибки|Не сохранено: :count ошибок',
        'fix_fields' => 'Не сохранено: исправьте :count поле.|Не сохранено: исправьте :count поля.|Не сохранено: исправьте :count полей.',
        'tab_errors' => ':count ошибка|:count ошибки|:count ошибок',
        'shortcut' => ':keys — сохранить',
        'back_to_list' => 'К списку',
        'leave_unsaved' => 'Уйти со страницы? Несохранённые правки пропадут.',
        'record' => 'Запись',
        'number' => 'Номер',
        'created' => 'Создана',
        'updated' => 'Изменена',
    ],

    'delete' => [
        'title' => 'Подтверждение удаления',
        'title_named' => 'Удалить «:title»?',
        'to_trash' => 'Запись попадёт в корзину и пролежит там :days: до тех пор её можно вернуть.',
        'to_trash_forever' => 'Запись попадёт в корзину и пролежит там, пока корзину не очистят: до тех пор её можно вернуть.',
        'for_good' => 'Запись будет удалена насовсем. Отменить это нельзя.',
    ],

    'table' => [
        'empty' => 'Нет данных',
        'menu' => 'Действия: :title',
        'number' => '№ :id',
        'delete' => 'Удалить…',
    ],

    'pagination' => [
        'showing' => 'Показано :from - :to из :total',
    ],

    'seo' => [
        'title' => 'META TITLE',
        'title_hint' => 'Заголовок вкладки браузера. Оставьте пустым — подставится название',
        'keywords' => 'META KEYWORDS',
        'keywords_hint' => 'Ключевые слова через запятую',
        'description' => 'META DESCRIPTION',
        'description_hint' => 'Описание для поисковой выдачи. Оставьте пустым — возьмётся из анонса',
        'page_title' => 'Заголовок элемента (H1)',
        'page_title_hint' => 'Заголовок на самой странице. Оставьте пустым — подставится название',
        'preview_picture_alt' => 'Картинка анонса: ALT',
        'preview_picture_title' => 'Картинка анонса: TITLE',
        'preview_picture_file_name' => 'Картинка анонса: имя файла',
        'detail_picture_alt' => 'Детальная картинка: ALT',
        'detail_picture_title' => 'Детальная картинка: TITLE',
        'detail_picture_file_name' => 'Детальная картинка: имя файла',
        'tags' => 'Теги',
        'tags_hint' => 'Слова или словосочетания через запятую',
        'og_image' => 'OG изображение',
        'og_image_hint' => 'Картинка для превью при репосте в соцсети',
    ],
];
