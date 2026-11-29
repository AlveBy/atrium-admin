<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Builder;

use Atrium\Admin\Fields\Field;
use Atrium\Admin\Fields\NumberField;
use Atrium\Admin\Fields\SelectField;

/**
 * The tree a page of the site builder is made of (docs/site-builder.md):
 *
 *     {"version": 1, "sections": [
 *         {"id": "s1", "settings": {"width": "default", "tone": "plain"}, "columns": [
 *             {"id": "c1", "settings": {"span": 12}, "blocks": [
 *                 {"id": "b1", "type": "text", "settings": {"html": {"en": "<p>Hi</p>"}}}
 *             ]}
 *         ]}
 *     ]}
 *
 * One tree serves every language: translatable settings hold one value per
 * language. Ids are unique within the tree.
 *
 * Any node may also say how it stands on a screen of one width:
 *
 *     {"id": "c1", "settings": {"span": 6}, "screens": {"phone": {"visibility": "hidden"}}, "blocks": []}
 */
final class Layout
{
    public const VERSION = 1;

    public const MAX_SECTIONS = 100;

    /** A row is a grid of twelve, so no more columns than that. */
    public const MAX_COLUMNS = 12;

    /** Blocks in one column. */
    public const MAX_BLOCKS = 100;

    public const ID = '/^[A-Za-z0-9_-]{1,40}$/D';

    public const WIDTHS = ['narrow', 'default', 'full'];

    public const TONES = ['plain', 'tinted'];

    /**
     * The screen widths a page is set up for, widest first: a narrower one
     * takes the settings of the wider ones unless it has its own.
     */
    public const SCREENS = ['desktop', 'tablet', 'phone'];

    public const VISIBILITY = ['shown', 'hidden'];

    /** The steps of the space around and between nodes. */
    public const SPACES = ['none', 'small', 'medium', 'large'];

    /** The nodes of one list, so the places there are to take in it. */
    private const PLACES = ['section' => self::MAX_SECTIONS, 'column' => self::MAX_COLUMNS, 'block' => self::MAX_BLOCKS];

    /**
     * The sections of a stored tree, to draw them: none for a value that is
     * not a tree of this version.
     *
     * @return array<int,array<array-key,mixed>>
     */
    public static function sections(mixed $layout): array
    {
        return is_array($layout) && ($layout['version'] ?? null) === self::VERSION
            ? self::nodes($layout['sections'] ?? null)
            : [];
    }

    /**
     * The nodes of a list in a tree; anything else in it is left out.
     *
     * @return array<int,array<array-key,mixed>>
     */
    public static function nodes(mixed $list): array
    {
        return is_array($list) ? array_values(array_filter($list, is_array(...))) : [];
    }

    /**
     * The same text for the same tree, however its keys are ordered (a JSON
     * column of MySQL reorders them): tells whether a stored tree changed
     * since it was read.
     */
    public static function fingerprint(mixed $tree): string
    {
        return hash('sha256', serialize(self::sorted($tree)));
    }

    /**
     * The value with the keys of every map in it in order.
     */
    private static function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        ksort($value);

        return array_map(self::sorted(...), $value);
    }

    /**
     * @return array<int,Field>
     */
    public static function sectionFields(): array
    {
        return [
            self::choice('width', 'width', 'widths', self::WIDTHS)->default('default'),
            self::choice('tone', 'tone', 'tones', self::TONES)->default('plain'),
        ];
    }

    /**
     * @return array<int,Field>
     */
    public static function columnFields(): array
    {
        return [self::span()->default(self::MAX_COLUMNS)];
    }

    /**
     * What a node may set for one screen, under `screens.<screen>`. None of
     * it has a default: what is not set follows the wider screen. A column's
     * width on a desktop is the `span` of its settings, so only the narrower
     * screens have one here.
     *
     * @param  'section'|'column'|'block'  $level
     * @param  value-of<self::SCREENS>  $screen
     * @return array<int,Field>
     */
    public static function screenFields(string $level, string $screen): array
    {
        $fields = [
            self::choice('visibility', 'visibility', 'visibilities', self::VISIBILITY),
            self::number('order', 1, self::PLACES[$level]),
        ];

        if ($level === 'section') {
            $fields[] = self::choice('padding', 'padding', 'spaces', self::SPACES);
            $fields[] = self::choice('gap', 'column_gap', 'spaces', self::SPACES);
        }

        if ($level === 'column') {
            $fields[] = self::choice('gap', 'block_gap', 'spaces', self::SPACES);

            if ($screen !== 'desktop') {
                array_unshift($fields, self::span());
            }
        }

        return $fields;
    }

    private static function span(): NumberField
    {
        return self::number('span', 1, self::MAX_COLUMNS);
    }

    private static function number(string $name, int $min, int $max): NumberField
    {
        return NumberField::make($name)
            ->label(__("atrium::fields.layout.{$name}"))
            ->min($min)
            ->max($max)
            ->rules('integer');
    }

    /**
     * @param  array<int,string>  $values
     */
    private static function choice(string $name, string $label, string $group, array $values): SelectField
    {
        return SelectField::make($name)
            ->label(__("atrium::fields.layout.{$label}"))
            ->options(self::options($group, $values));
    }

    /**
     * @param  array<int,string>  $values
     * @return array<string,string>
     */
    private static function options(string $group, array $values): array
    {
        $options = [];

        foreach ($values as $value) {
            $options[$value] = __("atrium::fields.layout.{$group}.{$value}");
        }

        return $options;
    }
}
