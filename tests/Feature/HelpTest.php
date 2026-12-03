<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Support\Help;
use Atrium\Admin\Support\Locales;
use Atrium\Admin\Tests\TestCase;
use Illuminate\Support\Facades\Lang;
use Inertia\Testing\AssertableInertia;

/**
 * The built-in help of the pages, read from the `help.php` files of the
 * application and of every package.
 */
final class HelpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A package of its own: its translations are registered, its help is
        // given line by line.
        app('translator')->addNamespace('acme', __DIR__.'/../Fixtures/none');
    }

    public function test_a_package_gives_the_help_of_its_page(): void
    {
        $this->packageHelp([
            'guide' => 'https://example.com/acme',
            'groups.acme' => 'Acme things',
            'pages.posts.summary' => 'Posts of the blog.',
            'pages.posts.about' => 'What posts are for.',
            'pages.posts.steps' => ['Write one.', 'Publish it.'],
            'pages.posts.empty' => 'Posts appear here.',
            'pages.posts.related' => ['sites', 'languages'],
        ]);

        $this->assertSame([
            'key' => 'posts',
            'summary' => 'Posts of the blog.',
            'about' => 'What posts are for.',
            'steps' => ['Write one.', 'Publish it.'],
            'empty' => 'Posts appear here.',
            'related' => ['sites', 'languages'],
            'guide' => 'https://example.com/acme',
        ], app(Help::class)->forRoute('admin.posts.index'));
    }

    public function test_a_page_may_have_a_guide_of_its_own(): void
    {
        $this->packageHelp([
            'guide' => 'https://example.com/acme',
            'pages.posts.summary' => 'Posts of the blog.',
            'pages.posts.guide' => 'https://example.com/acme/posts',
        ]);

        $this->assertSame('https://example.com/acme/posts', app(Help::class)->page('posts')['guide'] ?? null);
    }

    public function test_what_a_page_leaves_out_is_empty(): void
    {
        $this->packageHelp([
            'pages.posts.summary' => 'Posts of the blog.',
            'pages.posts.steps' => 'Not a list',
        ]);

        $this->assertSame([
            'key' => 'posts',
            'summary' => 'Posts of the blog.',
            'about' => '',
            'steps' => [],
            'empty' => '',
            'related' => [],
            'guide' => '',
        ], app(Help::class)->page('posts'));
    }

    public function test_only_the_lines_of_a_list_are_kept(): void
    {
        $this->packageHelp([
            'pages.posts.summary' => 'Posts of the blog.',
            'pages.posts.steps' => ['Write one.', ['nested'], 'Publish it.'],
        ]);

        $this->assertSame(['Write one.', 'Publish it.'], app(Help::class)->page('posts')['steps'] ?? null);
    }

    public function test_a_page_without_a_summary_has_no_help(): void
    {
        $this->packageHelp(['pages.posts.about' => 'What posts are for.']);

        $this->assertNull(app(Help::class)->page('posts'));
        $this->assertNull(app(Help::class)->forRoute('admin.unknown.index'));
    }

    public function test_the_application_has_the_first_word(): void
    {
        $this->packageHelp(['pages.posts.summary' => 'From the package.', 'groups.acme' => 'Package group']);
        Lang::addLines(['help.pages.posts.summary' => 'From the application.', 'help.groups.acme' => 'Application group'], 'en');

        $this->assertSame('From the application.', app(Help::class)->page('posts')['summary'] ?? null);
        $this->assertSame('Application group', app(Help::class)->group('acme'));
    }

    public function test_a_line_missing_in_the_panel_language_comes_from_english(): void
    {
        $this->packageHelp(['pages.posts.summary' => 'Posts of the blog.', 'pages.posts.about' => 'In English.']);
        $this->packageHelp(['pages.posts.summary' => 'Записи блога.'], 'ru');
        app()->setLocale('ru');

        $help = app(Help::class)->page('posts');

        $this->assertNotNull($help);
        $this->assertSame('Записи блога.', $help['summary']);
        $this->assertSame('In English.', $help['about']);
    }

    public function test_the_page_is_found_by_the_key_of_its_route(): void
    {
        $help = app(Help::class);

        $this->assertSame('dashboard', $help->forRoute('admin.dashboard')['key'] ?? null);
        $this->assertSame('trash', $help->forRoute('admin.trash.index')['key'] ?? null);
        $this->assertSame('api-tokens', $help->forRoute('admin.api-tokens.index')['key'] ?? null);
        $this->assertNull($help->forRoute('site.admin.trash'));
        $this->assertNull($help->forRoute('trash.index'));
        $this->assertNull($help->forRoute(null));
    }

    public function test_a_menu_group_has_the_line_of_its_module(): void
    {
        $this->packageHelp(['groups.acme' => 'Acme things']);

        $this->assertSame('Acme things', app(Help::class)->group('acme'));
        $this->assertSame('', app(Help::class)->group('other'));
    }

    public function test_the_page_gets_its_help(): void
    {
        $this->packageHelp(['pages.posts.summary' => 'Posts of the blog.', 'pages.posts.related' => ['sites']]);

        $this->actingAs($admin = $this->admin(), 'admin')
            ->get('/admin/posts')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('help.key', 'posts')
                ->where('help.summary', 'Posts of the blog.')
                ->where('help.related', ['sites']));

        $this->actingAs($admin, 'admin')
            ->get('/admin/sites')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('help.key', 'sites')
                ->where('help.summary', __('atrium::help.pages.sites.summary')));
    }

    public function test_a_page_without_help_gets_none(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/posts')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('help', null));
    }

    public function test_the_help_is_not_sent_with_the_interface_strings(): void
    {
        $dictionary = app(Locales::class)->dictionary('en');

        $this->assertArrayHasKey('layout.help.button', $dictionary);
        $this->assertSame([], array_filter(array_keys($dictionary), static fn (string $key): bool => str_starts_with($key, 'help.')));
    }

    /**
     * @param  array<string,mixed>  $lines  under `acme::help`
     */
    private function packageHelp(array $lines, string $locale = 'en'): void
    {
        $prefixed = [];

        foreach ($lines as $key => $line) {
            $prefixed["help.{$key}"] = $line;
        }

        Lang::addLines($prefixed, $locale, 'acme');
    }
}
