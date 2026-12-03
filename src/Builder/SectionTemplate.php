<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Builder;

use Atrium\Admin\Builder\Concerns\ListsBlockTypes;

/**
 * A ready section of the section library: one or a few sections of the tree
 * (docs/site-builder.md) without ids, the category it is shown in, its name
 * and a picture of it. It is data only, like a landing template, and is put
 * into a page as a copy of its own (LandingTemplateCopy::sections()).
 *
 * @phpstan-import-type Section from LandingTemplate
 */
final class SectionTemplate
{
    use ListsBlockTypes;

    /**
     * @param  string  $category  the key of a category of the library
     * @param  string  $name  a translation key or the name itself
     * @param  string  $picture  the file the editor shows for the section
     * @param  array<int,Section>  $sections
     * @param  string  $description  a translation key or the text itself
     * @param  array<string,string>  $files  pictures of the section: a setting that
     *                                       holds one of these names gets a copy of the file
     */
    public function __construct(
        public readonly string $category,
        public readonly string $name,
        public readonly string $picture,
        public readonly array $sections,
        public readonly string $description = '',
        public readonly array $files = [],
    ) {}
}
