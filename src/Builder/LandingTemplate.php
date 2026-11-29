<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Builder;

/**
 * A ready page of the site builder, to start a new page from: a tree of
 * blocks without ids (docs/site-builder.md), its name and a picture of it. It
 * is data only; the page gets a copy of its own (LandingTemplateCopy).
 *
 * A text of a translatable setting is a translation key (or the text itself):
 * the copy writes it in every content language that has the line. A map of
 * language => text is taken as it is.
 *
 * @phpstan-type Block array{type:string,settings?:array<string,mixed>,screens?:array<string,mixed>}
 * @phpstan-type Column array{blocks:array<int,Block>,settings?:array<string,mixed>,screens?:array<string,mixed>}
 * @phpstan-type Section array{columns:array<int,Column>,settings?:array<string,mixed>,screens?:array<string,mixed>}
 */
final class LandingTemplate
{
    /**
     * @param  string  $name  a translation key or the name itself
     * @param  string  $picture  the file the editor shows for the template
     * @param  array<int,Section>  $sections
     * @param  string  $description  a translation key or the text itself
     * @param  array<string,string>  $files  pictures of the page: a setting that
     *                                       holds one of these names gets a copy of the file
     */
    public function __construct(
        public readonly string $name,
        public readonly string $picture,
        public readonly array $sections,
        public readonly string $description = '',
        public readonly array $files = [],
    ) {}

    /**
     * The types of its blocks, one for each block.
     *
     * @return array<int,string>
     */
    public function blockTypes(): array
    {
        $types = [];

        foreach ($this->sections as $section) {
            foreach ($section['columns'] as $column) {
                foreach ($column['blocks'] as $block) {
                    $types[] = $block['type'];
                }
            }
        }

        return $types;
    }
}
