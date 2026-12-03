<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Facades\Setting;
use Atrium\Admin\Models\AdminRole;
use Atrium\Admin\Models\AdminUser;
use Atrium\Admin\Models\Site;
use Atrium\Admin\Modules\Settings;
use Atrium\Admin\Support\Menu;
use Atrium\Admin\Tests\TestCase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The "Maps" screen of the panel: a provider and its keys for every site. The
 * keys here are made up.
 */
final class MapSettingsTest extends TestCase
{
    private const SCREEN = '/admin/map-settings';

    private const SAVE = '/admin/modules/maps/settings';

    private const KEY = 'fake-Yandex_key-0001';

    private function stored(): string
    {
        return (string) DB::table(Settings::TABLE)->where('module', 'maps')->value('values');
    }

    private function editor(): AdminUser
    {
        $user = AdminUser::query()->create(['name' => 'Editor', 'email' => 'editor@example.com', 'password' => 'secret-password', 'is_active' => true]);
        $user->roles()->attach(AdminRole::query()->create(['name' => 'Posts', 'permissions' => ['posts.view', 'posts.update']]));

        return $user->fresh();
    }

    public function test_a_superadmin_opens_the_settings_of_the_maps(): void
    {
        $this->actingAs($this->admin(), 'admin')->get(self::SCREEN)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Modules/Settings')
                ->where('module', ['key' => 'maps', 'name' => null, 'label' => 'Maps'])
                ->where('title', __('atrium::modules.settings_title', ['module' => 'Maps']))
                ->where('description', 'The maps of the panel and of the site: whose they are, and the keys for them.')
                ->has('fields', 3)
                ->where('fields.0.name', 'provider')
                ->where('fields.0.label', 'Map provider')
                ->where('fields.0.default', 'osm')
                ->where('fields.0.required', true)
                ->where('fields.0.options', [
                    ['value' => 'osm', 'label' => 'OpenStreetMap'],
                    ['value' => 'yandex', 'label' => 'Yandex Maps'],
                    ['value' => 'google', 'label' => 'Google Maps'],
                ])
                ->where('fields.1.name', 'yandex_api_key')
                ->where('fields.1.label', 'Yandex Maps API key')
                ->where('fields.1.maxLength', 200)
                ->where('fields.1.placeholder', null)
                ->where('fields.2.name', 'google_api_key')
                ->where('fields.2.label', 'Google Maps API key')
                ->where('values', [])
                ->where('site.name', Site::query()->orderBy('id')->value('name')));
    }

    public function test_the_keys_are_kept_encrypted_and_never_come_back(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->from(self::SCREEN)
            ->put(self::SAVE, ['provider' => 'yandex', 'yandex_api_key' => self::KEY, 'google_api_key' => ''])
            ->assertRedirect(self::SCREEN)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', __('atrium::modules.saved'));

        $this->assertStringNotContainsString(self::KEY, $this->stored());
        $this->assertSame(self::KEY, Crypt::decryptString(json_decode($this->stored(), true)['yandex_api_key']));
        app(Settings::class)->flush();
        $this->assertSame(self::KEY, Setting::get('maps.yandex_api_key'));

        $response = $this->actingAs($admin, 'admin')->get(self::SCREEN);

        $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('values', ['provider' => 'yandex'])
            ->where('fields.1.placeholder', '••••••••')
            ->where('fields.2.placeholder', null));
        $this->assertStringNotContainsString(self::KEY, (string) $response->getContent());
    }

    public function test_an_empty_field_keeps_the_saved_key(): void
    {
        $admin = $this->admin();
        app(Settings::class)->save('maps', ['yandex_api_key' => self::KEY]);

        $this->actingAs($admin, 'admin')->put(self::SAVE, ['provider' => 'google', 'yandex_api_key' => '', 'google_api_key' => 'fake-google-key'])
            ->assertSessionHasNoErrors();
        app(Settings::class)->flush();

        $this->assertSame([self::KEY, 'fake-google-key', 'google'], [Setting::get('maps.yandex_api_key'), Setting::get('maps.google_api_key'), Setting::get('maps.provider')]);
    }

    /**
     * @return array<string,array{array<string,mixed>,string}>
     */
    public static function refused(): array
    {
        return [
            'no provider' => [['provider' => ''], 'provider'],
            'an unknown provider' => [['provider' => 'here'], 'provider'],
            'a key with a space' => [['provider' => 'osm', 'yandex_api_key' => 'two words'], 'yandex_api_key'],
            'a key that leaves the address' => [['provider' => 'osm', 'google_api_key' => 'key&callback=alert'], 'google_api_key'],
            'a key with markup' => [['provider' => 'osm', 'google_api_key' => '"><script>'], 'google_api_key'],
            'a key with a line break' => [['provider' => 'osm', 'yandex_api_key' => "key\nnext"], 'yandex_api_key'],
            'a key too long' => [['provider' => 'osm', 'yandex_api_key' => str_repeat('a', 201)], 'yandex_api_key'],
            'a list for a key' => [['provider' => 'osm', 'yandex_api_key' => ['key']], 'yandex_api_key'],
        ];
    }

    /**
     * @param  array<string,mixed>  $values
     */
    #[DataProvider('refused')]
    public function test_what_is_no_provider_or_no_key_is_refused(array $values, string $field): void
    {
        $this->actingAs($this->admin(), 'admin')->from(self::SCREEN)->put(self::SAVE, $values)
            ->assertRedirect(self::SCREEN)
            ->assertSessionHasErrors($field);

        $this->assertSame(0, DB::table(Settings::TABLE)->count());
    }

    public function test_the_longest_key_is_taken(): void
    {
        $this->actingAs($this->admin(), 'admin')->put(self::SAVE, ['provider' => 'osm', 'yandex_api_key' => str_repeat('a', 200)])
            ->assertSessionHasNoErrors();
        app(Settings::class)->flush();

        $this->assertSame(str_repeat('a', 200), Setting::get('maps.yandex_api_key'));
    }

    public function test_only_a_superadmin_sets_up_the_maps(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor, 'admin')->get(self::SCREEN)->assertForbidden();
        $this->actingAs($editor, 'admin')->get(self::SAVE)->assertForbidden();
        $this->actingAs($editor, 'admin')->put(self::SAVE, ['provider' => 'google'])->assertForbidden();
        $this->assertSame(0, DB::table(Settings::TABLE)->count());
        $this->assertNotContains('admin.map-settings.index', array_column(app(Menu::class)->items($editor), 'route'));
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $this->get(self::SCREEN)->assertRedirect('/admin/login');
    }

    public function test_the_demo_keeps_the_keys_as_they_are(): void
    {
        config(['atrium.demo.enabled' => true]);

        $this->actingAs($this->admin(), 'admin')->put(self::SAVE, ['provider' => 'google'])->assertForbidden();

        $this->assertSame(0, DB::table(Settings::TABLE)->count());
    }

    public function test_the_menu_leads_to_the_maps_after_the_trash(): void
    {
        $menu = app(Menu::class)->items($this->admin());
        $routes = array_column($menu, 'route');

        $this->assertSame(['label' => 'Maps', 'route' => 'admin.map-settings.index', 'icon' => 'map-pin'], $menu[array_search('admin.map-settings.index', $routes, true)]);
        $this->assertSame(array_search('admin.trash.index', $routes, true) + 1, array_search('admin.map-settings.index', $routes, true));
    }

    public function test_a_menu_that_lists_the_maps_keeps_them_where_it_put_them(): void
    {
        config(['atrium.menu' => [['label' => 'Setup', 'children' => [['label' => 'Our maps', 'route' => 'admin.map-settings.index']]]]]);

        $menu = app(Menu::class)->items($this->admin());

        $this->assertSame('Our maps', $menu[0]['children'][0]['label']);
        $this->assertNotContains('admin.map-settings.index', array_column($menu, 'route'));
    }

    public function test_settings_nobody_declares_have_no_screen(): void
    {
        $this->actingAs($this->admin(), 'admin')->get('/admin/modules/nothing/settings')->assertNotFound();
    }
}
