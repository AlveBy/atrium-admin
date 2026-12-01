<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Api\ApiResources;
use Atrium\Admin\Support\Menu;
use Atrium\Admin\Tests\TestCase;
use Illuminate\Support\Facades\Lang;
use Inertia\Testing\AssertableInertia;

final class MenuTest extends TestCase
{
    public function test_modules_appear_in_the_menu_without_menu_config(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/posts')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('menu.0.route', 'admin.dashboard')
                ->where('menu.1.route', 'admin.posts.index')
                ->where('menu.1.label', 'Posts'));
    }

    public function test_a_module_already_in_the_menu_config_is_not_duplicated(): void
    {
        config(['atrium.menu' => [
            ['label' => 'Content', 'children' => [['label' => 'Blog', 'route' => 'admin.posts.index']]],
        ]]);

        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/posts')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('menu', 6)
                ->where('menu.0.children.0.label', 'Blog')
                // The panel's own modules, not in this menu config: added once.
                ->where('menu.1.route', 'admin.sites.index')
                ->where('menu.2.route', 'admin.languages.index')
                ->where('menu.3.route', 'admin.activity.index')
                ->where('menu.4.route', 'admin.trash.index')
                ->where('menu.5.route', 'admin.map-settings.index'));
    }

    public function test_a_module_named_like_a_translation_file_keeps_its_name(): void
    {
        $this->translationFiles('Posts');

        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/posts')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('menu.1.route', 'admin.posts.index')
                ->where('menu.1.label', 'Posts'));
    }

    public function test_configured_labels_named_like_translation_files_stay_as_written(): void
    {
        $this->translationFiles('Content', 'Blog');
        config(['atrium.menu' => [
            ['label' => 'Content', 'children' => [['label' => 'Blog', 'route' => 'admin.posts.index']]],
            ['label' => 'Blog', 'route' => 'admin.sites.index'],
        ]]);

        $menu = app(Menu::class)->items();

        $this->assertSame('Content', $menu[0]['label']);
        $this->assertSame('Blog', $menu[0]['children'][0]['label']);
        $this->assertSame('Blog', collect($menu)->firstWhere('route', 'admin.sites.index')['label']);
        // The permissions, the API tokens and the API docs name modules the same way.
        $this->assertSame('Content / Blog', app(ApiResources::class)->label('posts'));
        $this->assertSame('Blog', app(ApiResources::class)->label('sites'));
    }

    public function test_configured_labels_that_are_translation_keys_are_translated(): void
    {
        config(['atrium.menu' => [
            ['label' => 'atrium::menu.activity', 'children' => [['label' => 'atrium::menu.trash', 'route' => 'admin.posts.index']]],
            ['label' => 'atrium::menu.modules', 'route' => 'admin.sites.index'],
        ]]);

        $menu = app(Menu::class)->items();

        $this->assertSame('Activity log', $menu[0]['label']);
        $this->assertSame('Trash', $menu[0]['children'][0]['label']);
        $this->assertSame('Modules', collect($menu)->firstWhere('route', 'admin.sites.index')['label']);
        $this->assertSame('Activity log / Trash', app(ApiResources::class)->label('posts'));
        $this->assertSame('Modules', app(ApiResources::class)->label('sites'));
    }

    public function test_the_admin_page_ships_only_admin_routes_to_the_browser(): void
    {
        $html = $this->get('/admin/login')->assertOk()->getContent();

        $this->assertStringContainsString('"admin.login"', (string) $html);
        $this->assertStringNotContainsString('"storage.local"', (string) $html);
    }

    /**
     * What a disk that ignores case does, on any disk: __('Posts') reads
     * lang/en/posts.php and answers with the whole file.
     */
    private function translationFiles(string ...$names): void
    {
        foreach ($names as $name) {
            Lang::addLines(["{$name}.module" => $name], 'en');
        }
    }
}
