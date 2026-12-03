<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Builder;

use Atrium\Admin\Hooks\Hooks;

/**
 * The ready sections the page editor offers under "Add section", by key, and
 * the categories they are sorted into. Both are registries of the hooks, like
 * the landing templates:
 *
 *     $hooks->register(SectionLibrary::CATEGORIES, 'menu', 'acme::sections.menu', 130);
 *     $hooks->register(SectionLibrary::REGISTRY, 'menu-dishes', new SectionTemplate('menu', …), 130);
 *
 * A section is offered while its category is registered and every block of
 * it works now.
 */
final class SectionLibrary
{
    /** The hook registry that modules put their sections in. */
    public const REGISTRY = 'atrium.site.sections';

    /** The hook registry of the categories: key => name (a translation key or the name). */
    public const CATEGORIES = 'atrium.site.section_categories';

    public function __construct(
        private readonly Hooks $hooks,
        private readonly BlockTypes $types,
    ) {}

    /**
     * The categories, in their order.
     *
     * @return array<string,string> key => name, a translation key or the name itself
     */
    public function categories(): array
    {
        return array_filter($this->hooks->registered(self::CATEGORIES), is_string(...));
    }

    /**
     * The sections that can be offered now.
     *
     * @return array<string,SectionTemplate>
     */
    public function all(): array
    {
        $types = array_keys($this->types->all());
        $categories = $this->categories();

        return array_filter(
            $this->hooks->registered(self::REGISTRY),
            static fn (mixed $section): bool => $section instanceof SectionTemplate
                && isset($categories[$section->category])
                && array_diff($section->blockTypes(), $types) === [],
        );
    }

    public function get(string $key): ?SectionTemplate
    {
        return $this->all()[$key] ?? null;
    }
}
