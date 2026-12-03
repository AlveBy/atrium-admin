<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Support;

use Illuminate\Translation\Translator;

/**
 * The built-in help of the panel's pages: a line under the title, a panel
 * of what the section is for, and a hint on an empty list.
 *
 * It is read from `help.php` translation files, so a package needs no code
 * for it: the application's own `lang/{locale}/help.php` first, then that of
 * every package that registers its translations (`{namespace}::help`).
 *
 *     'guide' => 'https://…',                    // the full guide of the file's pages
 *     'groups' => ['shop' => 'One line'],        // a group of the menu, by the module's key
 *     'pages' => [
 *         'shop_orders' => [                     // admin.shop_orders.index and the rest
 *             'summary' => 'One line under the title',
 *             'about' => 'What the section is for',
 *             'steps' => ['First steps', '…'],
 *             'empty' => 'What an empty list will hold',
 *             'related' => ['shop_products'],    // other pages, by key
 *             'guide' => 'https://…',            // instead of the file's
 *         ],
 *     ],
 *
 * A page is found by the key of its route, `admin.{key}` or
 * `admin.{key}.{action}`. A line missing in the panel's language is taken
 * from the fallback language; a page with no summary has no help.
 */
final class Help
{
    public function __construct(private readonly Translator $translator) {}

    /**
     * The help of the page a route belongs to.
     *
     * @return array{key:string,summary:string,about:string,steps:list<string>,empty:string,related:list<string>,guide:string}|null
     */
    public function forRoute(?string $route): ?array
    {
        return preg_match('/^admin\.([a-z0-9_-]+)/', (string) $route, $match) === 1 ? $this->page($match[1]) : null;
    }

    /**
     * @return array{key:string,summary:string,about:string,steps:list<string>,empty:string,related:list<string>,guide:string}|null
     */
    public function page(string $key): ?array
    {
        foreach ($this->files() as $file) {
            $page = "{$file}.pages.{$key}";

            if ($this->text("{$page}.summary") !== '') {
                return [
                    'key' => $key,
                    'summary' => $this->text("{$page}.summary"),
                    'about' => $this->text("{$page}.about"),
                    'steps' => $this->list("{$page}.steps"),
                    'empty' => $this->text("{$page}.empty"),
                    'related' => $this->list("{$page}.related"),
                    'guide' => $this->text("{$page}.guide") ?: $this->text("{$file}.guide"),
                ];
            }
        }

        return null;
    }

    /**
     * The line of a menu group, by the key of its module; empty when none.
     */
    public function group(string $key): string
    {
        foreach ($this->files() as $file) {
            $line = $this->text("{$file}.groups.{$key}");

            if ($line !== '') {
                return $line;
            }
        }

        return '';
    }

    /**
     * @return list<string>
     */
    private function files(): array
    {
        $namespaces = array_keys($this->translator->getLoader()->namespaces());

        return ['help', ...array_map(static fn (string $namespace): string => "{$namespace}::help", $namespaces)];
    }

    private function text(string $key): string
    {
        $line = $this->translator->has($key) ? $this->translator->get($key) : null;

        return is_string($line) ? $line : '';
    }

    /**
     * @return list<string>
     */
    private function list(string $key): array
    {
        // A missing list comes back as its key, a string.
        $lines = $this->translator->get($key);

        return is_array($lines) ? array_values(array_filter($lines, 'is_string')) : [];
    }
}
