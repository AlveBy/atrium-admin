<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Builder;

use Atrium\Admin\Fields\Field;
use Closure;

/**
 * A kind of block of the site builder: what the editor asks for and how the
 * site draws it. A module puts its types in the registry of the hooks:
 *
 *     $hooks->register(BlockTypes::REGISTRY, 'price', new PriceBlock);
 *
 * The key is what a page's tree keeps as the block's `type`, so it must not
 * change once pages use it.
 */
abstract class BlockType
{
    /** The name on the editor's list of blocks. */
    abstract public function label(): string;

    /** The Blade view that draws one block. */
    abstract public function view(): string;

    /**
     * The settings of a block: the same fields a form is made of. Their names
     * are the keys of the block's `settings`.
     *
     * @return array<int,Field>
     */
    public function fields(): array
    {
        return [];
    }

    /**
     * The setting the rest of the settings depend on, or null: the fields of
     * a list of records depend on the module it lists.
     */
    public function variantBy(): ?string
    {
        return null;
    }

    /**
     * The further settings per value of variantBy(). A function for each, so
     * that only the chosen one's fields are made.
     *
     * @return array<array-key,Closure(): array<int,Field>>
     */
    public function variants(): array
    {
        return [];
    }

    /**
     * Every field a block with these settings is made of: fields() and those
     * of the chosen value of variantBy().
     *
     * @param  array<array-key,mixed>  $settings
     * @return array<int,Field>
     */
    final public function fieldsFor(array $settings): array
    {
        $by = $this->variantBy();
        // Nothing chosen is the variant "", for a type that has one.
        $value = $by === null ? null : ($settings[$by] ?? '');
        $variant = is_string($value) || is_int($value) ? ($this->variants()[$value] ?? null) : null;

        return $variant === null ? $this->fields() : [...$this->fields(), ...$variant()];
    }

    /**
     * The settings that are written per content language: the tree keeps
     * `{"en": …, "de": …}` for them and the view gets the visitor's one.
     *
     * @return array<int,string>
     */
    public function translatable(): array
    {
        return [];
    }

    /**
     * What is wrong with settings whose fields are each in order but do not
     * go together, such as one that names another; null when they do. Asked
     * when the page is published, with the translatable ones still as stored.
     *
     * @param  array<array-key,mixed>  $settings
     */
    public function settingsProblem(array $settings): ?string
    {
        return null;
    }

    /**
     * What the view gets, made of the stored settings (translatable ones are
     * already in the visitor's language, or null). Null when there is nothing
     * to draw: the block is left out of the page, its files too. Settings can
     * be missing or of any shape; a tree may be older than the type.
     *
     * @param  array<string,mixed>  $settings
     * @return array<string,mixed>|null
     */
    public function data(array $settings): ?array
    {
        return $settings;
    }

    /**
     * data() for a type that has to know where its block is on the page, or
     * what else the page holds. This is what the site calls.
     *
     * @param  array<string,mixed>  $settings
     * @return array<string,mixed>|null
     */
    public function dataFor(array $settings, BlockContext $context): ?array
    {
        return $this->data($settings);
    }

    /**
     * CSS files of this type, as paths on disk. A page with such a block gets
     * their text once; a page without one gets nothing.
     *
     * @return array<int,string>
     */
    public function styles(): array
    {
        return [];
    }

    /**
     * JavaScript files of this type, as paths on disk, added the same way.
     *
     * @return array<int,string>
     */
    public function scripts(): array
    {
        return [];
    }

    /**
     * Where a setting of the block takes the editor to the record it names:
     * the form of a form block opens in the form editor. Per setting, per
     * value of it: the address, the words of the link, the element of the
     * block the editor draws (a CSS selector; the editor draws it as wide as
     * the page does), a notice for what the page does not show now (null when it shows everything), and whether
     * the record has changes kept as a draft, not published. Only what the
     * administrator may open.
     *
     * @return array<string,array<string,array{url:string,element?:string,label:string,notice:?string,pending:bool}>>
     */
    public function opens(): array
    {
        return [];
    }

    /**
     * Whether the type works now (its module is installed). An unavailable
     * one is not offered, and the blocks of it on pages are left out.
     */
    public function available(): bool
    {
        return true;
    }
}
