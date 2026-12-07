<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

/*
 * The page editor of a layout field: its palette, structure, settings,
 * preview, drafts and versions (docs/site-builder.md).
 */

return [
    'title' => 'Page editor: :title',
    'open' => 'Open the page editor',
    'back' => 'Back to the form',
    'save_draft' => 'Save draft',
    'publish' => 'Publish',
    'failed' => 'It did not work. Check the connection and try again.',
    'leave' => 'The changes are not saved. Leave the editor and lose them?',
    'stale' => 'The published page changed after this draft was started. Publishing asks before it replaces those changes.',
    'hidden' => 'This page is switched off: publishing does not put it on the site.',
    'palette' => 'Blocks',
    'palette_hint' => 'Drag a block into a column, or press it to put it after what is selected.',
    'add_type' => 'Add block: :type',
    'column_full' => 'No room for one more block here.',
    'structure' => 'Page structure',
    'drop_here' => 'Drag a block here',
    'has_error' => 'Error',
    'not_drawn' => 'Not shown on the page yet',
    'settings' => 'Settings',
    'nothing_selected' => 'Select a section, a column or a block to change its settings.',
    'move_to' => 'Move to column',
    'move' => 'Move',
    'status' => [
        'published' => 'Published',
        'unsaved' => 'Unsaved changes',
        'draft' => 'Draft saved on :date, not published',
        'draft_by' => 'Draft saved on :date by :author, not published',
    ],
    'notices' => [
        'draft' => 'The draft is saved. The site shows the published page.',
        'publish' => 'Published.',
        'discard' => 'The changes are discarded.',
        'version' => 'The version is open in the editor. Publish it to put it on the site.',
    ],
    'discard' => [
        'button' => 'Discard changes',
        'title' => 'Discard the changes?',
        'question' => 'The draft and the unsaved changes are removed; the editor goes back to the published page.',
    ],
    'conflicts' => [
        'draft' => 'Someone saved or discarded the draft of this page after you opened it.',
        'published' => 'The published page changed after this editing started.',
    ],
    'conflict' => [
        'title' => 'The page was changed elsewhere',
        'hint' => 'Loading the newer page drops your unsaved changes. Continuing replaces the other changes with yours.',
        'reload' => 'Load the newer page',
        'force' => 'Continue anyway',
    ],
    'versions' => [
        'button' => 'Versions',
        'title' => 'Earlier versions of the page',
        'hint' => 'Opening a version changes nothing on the site until you publish it.',
        'replaces' => 'Opening a version replaces your unsaved changes.',
        'open' => 'Open in the editor',
        'current' => 'published now',
    ],
    'view' => [
        'label' => 'View',
        'canvas' => 'Canvas',
        'outline' => 'Structure',
    ],
    'edit' => [
        'start' => 'Edit text',
        'done' => 'Done',
        'toolbar' => 'Text formatting',
        'bold' => 'Bold',
        'italic' => 'Italic',
        'heading' => 'Heading',
        'subheading' => 'Subheading',
        'paragraph' => 'Paragraph',
        'list' => 'List',
        'numbered' => 'Numbered list',
        'hint' => 'Writing in the text: what you type changes the page at once. Esc or Done ends it.',
        'embedded' => 'This text holds an inserted form or block: edit it in the settings.',
        'editing' => 'Editing: :place',
        'pointer' => 'Click the page to select a part of it. Click a selected text to write in it.',
    ],
    'image' => [
        'choose' => 'Choose image',
        'change' => 'Change image',
        'alt' => 'Image description',
        'caption' => 'Caption',
        'toolbar' => 'Picture',
        'hint' => 'Click the selected picture to choose another one.',
        'empty' => 'No image chosen yet: until you choose one, the block is not shown on the page.',
    ],
    'preview' => [
        'title' => 'Preview',
        'updating' => 'Updating…',
        'hint' => 'Click the page to select a part of it.',
        'failed' => 'The preview could not be drawn.',
        'selected' => 'Selected: :place',
    ],
    'screens' => [
        'label' => 'Screen width',
        'on' => [
            'desktop' => 'On a desktop',
            'tablet' => 'On a tablet',
            'phone' => 'On a phone',
        ],
        'hint' => [
            'desktop' => 'Tablets and phones follow these settings unless they have their own.',
            'tablet' => 'For screens up to 1024 pixels wide. What is not set follows the desktop; phones follow these settings.',
            'phone' => 'For screens up to 640 pixels wide. What is not set follows the tablet and the desktop. A column takes the whole width unless its width is set here.',
        ],
        'every' => 'On every screen',
        'inherit' => 'Not set: :value',
        'as_structure' => 'As in the structure',
        'order_hint' => 'Moves it on the screen only. The keyboard and screen readers keep the order of the structure.',
        'hidden' => 'Hidden on this screen',
    ],
    'templates' => [
        'title' => 'Start the page',
        'hint' => 'An empty page or a ready template. The template is copied into the page: replace its texts and pictures with your own.',
        'empty' => 'Empty',
        'empty_hint' => 'Add sections and blocks yourself.',
        'copying' => 'Copying the template…',
        'unknown' => 'This template is not available any more. Reload the page.',
    ],
    'sections' => [
        'open' => 'Ready section',
        'title' => 'Ready sections',
        'hint' => 'The section is copied into the page as ordinary sections and blocks: replace its texts and pictures with your own. It takes the colours and fonts of the site.',
        'search' => 'Search',
        'where' => 'Put it',
        'top' => 'At the top of the page',
        'after' => 'After section :number',
        'end' => 'At the end of the page',
        'categories' => 'Categories',
        'all' => 'All',
        'found' => ':count section|:count sections',
        'nothing' => 'No section matches the search.',
        'copying' => 'Copying the section…',
        'full' => 'The page has as many sections as it may have.',
        'unknown' => 'This section is not available any more. Reload the page.',
    ],
    'said' => [
        'added' => 'Added: :place',
        'moved' => 'Moved, now at: :place',
        'removed' => 'Removed: :place',
        'template' => 'Added the template: :place',
        'section' => 'Added the section: :place',
    ],
    'count' => [
        'sections' => ':count section|:count sections',
        'blocks' => ':count block|:count blocks',
        'empty' => 'The page has no blocks yet.',
    ],
];
