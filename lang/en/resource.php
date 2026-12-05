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
    'created' => 'Record created.',
    'updated' => 'Record updated.',
    'deleted' => 'Record deleted.',
    'cannot_delete' => 'This record cannot be deleted.',
    'delete_failed' => 'Could not delete the record.',
    'add_item' => 'Add item',

    'title' => [
        'create' => 'Create :label',
        'edit' => 'Edit: :title',
    ],

    'index' => [
        'total' => 'Total records: :count',
        'search_placeholder' => 'Search…',
        'search_clear' => 'Clear search',
        'empty' => 'Nothing here yet.',
        'create_first' => 'Create the first one',
        'more' => 'More',
        'nothing_found' => 'Nothing found',
        'nothing_found_for' => 'Nothing matches “:search”. Check the spelling or reset the search and filters.',
        'nothing_found_filters' => 'No records match the chosen filters.',
        'reset' => 'Reset search and filters',
    ],

    'filters' => [
        'title' => 'Filters',
        'any' => 'Any',
        'yes' => 'Yes',
        'no' => 'No',
        'reset' => 'Reset filters',
    ],

    'form' => [
        'breadcrumb_create' => 'New',
        'empty_tab' => 'No fields to show',
        'read_only' => 'Read-only: your role lets you view this record but not change it.',
        'saving' => 'Saving…',
        'unsaved' => 'Unsaved changes',
        'saved' => 'All changes saved',
        'not_saved' => 'Not saved: :count error|Not saved: :count errors',
        'fix_fields' => 'Not saved: fix :count field.|Not saved: fix :count fields.',
        'tab_errors' => ':count error|:count errors',
        'shortcut' => ':keys to save',
        'back_to_list' => 'Back to list',
        'leave_unsaved' => 'Leave this page? The changes you have not saved will be lost.',
        'record' => 'Record',
        'number' => 'Number',
        'created' => 'Created',
        'updated' => 'Changed',
    ],

    'delete' => [
        'title' => 'Confirm deletion',
        'title_named' => 'Delete “:title”?',
        'to_trash' => 'The record goes to the trash and stays there for :days: until then it can be restored.',
        'to_trash_forever' => 'The record goes to the trash and stays there until the trash is emptied: until then it can be restored.',
        'for_good' => 'The record will be deleted for good. This cannot be undone.',
    ],

    'table' => [
        'empty' => 'No data',
        'menu' => 'Actions: :title',
        'number' => 'No. :id',
        'delete' => 'Delete…',
    ],

    'pagination' => [
        'showing' => 'Showing :from–:to of :total',
    ],

    'seo' => [
        'title' => 'META TITLE',
        'title_hint' => 'Browser tab title. Leave empty to use the name',
        'keywords' => 'META KEYWORDS',
        'keywords_hint' => 'Keywords, separated by commas',
        'description' => 'META DESCRIPTION',
        'description_hint' => 'Description for search results. Leave empty to use the preview text',
        'page_title' => 'Page heading (H1)',
        'page_title_hint' => 'Heading on the page itself. Leave empty to use the name',
        'preview_picture_alt' => 'Preview picture: ALT',
        'preview_picture_title' => 'Preview picture: TITLE',
        'preview_picture_file_name' => 'Preview picture: file name',
        'detail_picture_alt' => 'Detail picture: ALT',
        'detail_picture_title' => 'Detail picture: TITLE',
        'detail_picture_file_name' => 'Detail picture: file name',
        'tags' => 'Tags',
        'tags_hint' => 'Words or phrases, separated by commas',
        'og_image' => 'OG image',
        'og_image_hint' => 'Preview picture for sharing on social networks',
    ],
];
