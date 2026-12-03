<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Models\AdminRole;
use Atrium\Admin\Models\AdminUser;
use Atrium\Admin\Modules\Module;
use Atrium\Admin\Modules\Modules;
use Atrium\Admin\Support\Menu;
use Atrium\Admin\Tests\Fixtures\Crate;
use Atrium\Admin\Tests\Fixtures\Dossier;
use Atrium\Admin\Tests\Fixtures\Journal;
use Atrium\Admin\Tests\Fixtures\Kit;
use Atrium\Admin\Tests\Fixtures\Ledger;
use Atrium\Admin\Tests\Fixtures\Memo;
use Atrium\Admin\Tests\Fixtures\Note;
use Atrium\Admin\Tests\TestCase;
use Illuminate\Support\Facades\Lang;
use Inertia\Testing\AssertableInertia;

/**
 * The models of one module package are one group of the sidebar, named
 * after the package, unless the menu config places them or the package
 * places them itself.
 */
final class MenuGroupsTest extends TestCase
{
    private const NOTES = ['key' => 'notebook', 'label' => 'Notebook', 'icon' => 'document'];

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('atrium.modules', ['acme/atrium-notebook', 'acme/atrium-journal', 'acme/atrium-ledger', 'acme/atrium-kits']);
        $app->resolving(Modules::class, static function (Modules $modules): void {
            // The main model first, the reference list after it.
            $modules->add(self::module('acme/atrium-notebook', [Note::class, Memo::class], ['title' => 'Notebook', 'menu' => ['icon' => 'document']]));
            $modules->add(self::module('acme/atrium-journal', [Journal::class], ['menu' => ['icon' => 'clock']]));
            $modules->add(self::module('acme/atrium-ledger', [Ledger::class, Dossier::class], ['menu' => false]));
            // Neither a title nor an icon.
            $modules->add(self::module('acme/atrium-kits', [Kit::class, Crate::class]));
        });
    }

    public function test_the_models_of_one_package_are_one_group_named_after_it(): void
    {
        $menu = app(Menu::class)->items();

        $this->assertSame([
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'home'],
            self::NOTES + ['children' => [
                ['label' => 'Notes', 'route' => 'admin.notes.index', 'icon' => 'document'],
                ['label' => 'Memos', 'route' => 'admin.memos.index', 'icon' => 'document'],
            ]],
            // One model: an entry of its own, with the package's icon.
            ['label' => 'Journal', 'route' => 'admin.journals.index', 'icon' => 'clock'],
            // "menu": false: the package places its entries itself.
            ['label' => 'Ledger', 'route' => 'admin.ledgers.index', 'icon' => 'folder'],
            ['label' => 'Dossiers', 'route' => 'admin.dossiers.index', 'icon' => 'folder'],
            // Named by its key, in a folder.
            ['key' => 'kits', 'label' => 'Kits', 'icon' => 'folder', 'children' => [
                ['label' => 'Kits', 'route' => 'admin.kits.index', 'icon' => 'folder'],
                ['label' => 'Crates', 'route' => 'admin.crates.index', 'icon' => 'folder'],
            ]],
            // The application's own model.
            ['label' => 'Posts', 'route' => 'admin.posts.index', 'icon' => 'folder'],
        ], array_slice($menu, 0, 7));
    }

    public function test_a_model_placed_in_the_menu_config_leaves_the_group_and_a_lone_one_needs_none(): void
    {
        config(['atrium.menu' => [['label' => 'Memos by hand', 'route' => 'admin.memos.index']]]);

        $menu = app(Menu::class)->items();

        $this->assertSame(['label' => 'Memos by hand', 'route' => 'admin.memos.index'], $menu[0]);
        // The panel's own sites and languages, then what is left of the package.
        $this->assertSame(['label' => 'Notes', 'route' => 'admin.notes.index', 'icon' => 'document'], $menu[3]);
        $this->assertSame('admin.journals.index', $menu[4]['route']);
        $this->assertSame(['kits'], array_column(array_filter($menu, static fn (array $item): bool => isset($item['children'])), 'key'));
    }

    public function test_every_model_placed_by_hand_leaves_no_group_behind(): void
    {
        config(['atrium.menu' => [['label' => 'Desk', 'children' => [
            ['label' => 'Notes', 'route' => 'admin.notes.index'],
            ['label' => 'Memos', 'route' => 'admin.memos.index'],
        ]]]]);

        $menu = app(Menu::class)->items();

        $this->assertSame('Desk', $menu[0]['label']);
        $this->assertSame([], array_filter($menu, static fn (array $item): bool => ($item['key'] ?? null) === 'notebook'));
        $this->assertSame('admin.journals.index', $menu[3]['route']);
    }

    public function test_the_page_gets_the_group_and_an_administrator_without_a_model_gets_the_rest(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/notes')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('menu.1.key', 'notebook')
                ->where('menu.1.children.1.route', 'admin.memos.index'));

        $menu = app(Menu::class)->items($this->adminWith(['notes.view', 'journals.view']));

        $this->assertSame(self::NOTES + ['children' => [['label' => 'Notes', 'route' => 'admin.notes.index', 'icon' => 'document']]], $menu[1]);

        // Neither of its models: the group is gone.
        $menu = app(Menu::class)->items($this->adminWith(['journals.view']));

        $this->assertSame(['admin.dashboard', 'admin.journals.index', 'admin.activity.index', 'admin.trash.index'], array_column($menu, 'route'));
        $this->assertSame([], array_filter($menu, static fn (array $item): bool => isset($item['key'])));
    }

    public function test_a_group_carries_the_line_of_its_help_and_one_without_help_none(): void
    {
        Lang::addLines(['help.groups.notebook' => 'Notes and the memos about them.'], 'en');

        $menu = app(Menu::class)->items();

        $this->assertSame('Notes and the memos about them.', $menu[1]['description']);
        $this->assertSame('kits', $menu[5]['key']);
        $this->assertArrayNotHasKey('description', $menu[5]);
        $this->assertArrayNotHasKey('description', $menu[2]);

        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/notes')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('menu.1.description', 'Notes and the memos about them.'));
    }

    public function test_the_manifest_names_the_icon_and_may_keep_the_entries_apart(): void
    {
        $module = self::module('acme/atrium-a', [], ['menu' => ['icon' => 'star']]);
        $this->assertSame('star', $module->menuIcon);
        $this->assertTrue($module->menuGroup);

        $module = self::module('acme/atrium-a', [], ['menu' => ['icon' => 7]]);
        $this->assertSame('7', $module->menuIcon);

        $module = self::module('acme/atrium-a', [], ['menu' => false]);
        $this->assertNull($module->menuIcon);
        $this->assertFalse($module->menuGroup);

        $module = self::module('acme/atrium-a', []);
        $this->assertNull($module->menuIcon);
        $this->assertTrue($module->menuGroup);
    }

    /**
     * @param  array<int,string>  $permissions
     */
    private function adminWith(array $permissions): AdminUser
    {
        $admin = AdminUser::query()->create(['name' => 'Editor', 'email' => uniqid().'@example.com', 'password' => 'secret-password', 'is_active' => true]);
        $admin->roles()->attach(AdminRole::query()->create(['name' => uniqid(), 'permissions' => $permissions]));

        return $admin->fresh() ?? $admin;
    }

    /**
     * @param  array<int,class-string>  $resources
     * @param  array<string,mixed>  $manifest
     */
    private static function module(string $name, array $resources, array $manifest = []): Module
    {
        return Module::fromComposer(['name' => $name, 'type' => Modules::TYPE, 'extra' => ['atrium' => ['resources' => $resources, ...$manifest]]], '/tmp');
    }
}
