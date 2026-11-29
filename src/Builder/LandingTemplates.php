<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Builder;

use Atrium\Admin\Hooks\Hooks;

/**
 * The ready pages of the site builder, by key: what the editor offers for an
 * empty page. They are a registry of the hooks, like the block types:
 *
 *     $hooks->register(LandingTemplates::REGISTRY, 'course', new LandingTemplate(…));
 *
 * A template with a block of a type that does not work now is not offered.
 */
final class LandingTemplates
{
    /** The hook registry that modules put their templates in. */
    public const REGISTRY = 'atrium.site.landing_templates';

    public function __construct(
        private readonly Hooks $hooks,
        private readonly BlockTypes $types,
    ) {}

    /**
     * The templates every block of which works now.
     *
     * @return array<string,LandingTemplate>
     */
    public function all(): array
    {
        $types = array_keys($this->types->all());

        return array_filter(
            $this->hooks->registered(self::REGISTRY),
            static fn (mixed $template): bool => $template instanceof LandingTemplate && array_diff($template->blockTypes(), $types) === [],
        );
    }

    public function get(string $key): ?LandingTemplate
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * A text of a template in a language (the current one without it): the
     * translation line it names, or the text itself.
     */
    public static function line(string $text, ?string $locale = null): string
    {
        $line = trans($text, [], $locale);

        return is_string($line) ? $line : $text;
    }
}
