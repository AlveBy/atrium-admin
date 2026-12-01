<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Api\ApiDocumentation;
use Atrium\Admin\Fields\MapField;
use Atrium\Admin\Maps\Maps;
use Atrium\Admin\Models\Site;
use Atrium\Admin\Modules\Settings;
use Atrium\Admin\Support\Sites;
use Atrium\Admin\Tests\Fixtures\Place;
use Atrium\Admin\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Which maps are drawn and with whose key. The keys here are made up.
 */
final class MapsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('atrium.resources', [Place::class]);
    }

    private function maps(): Maps
    {
        return app(Maps::class);
    }

    /**
     * @param  array<string,mixed>  $values
     */
    private function settings(array $values, ?Site $site = null): void
    {
        app(Settings::class)->save(Maps::MODULE, $values, $site);
    }

    public function test_the_providers_are_named_in_the_language_of_the_panel(): void
    {
        $this->assertSame(['osm' => 'OpenStreetMap', 'yandex' => 'Yandex Maps', 'google' => 'Google Maps'], Maps::names());
        $this->assertSame(array_keys(Maps::names()), Maps::PROVIDERS);
    }

    public function test_a_fresh_install_draws_openstreetmap_without_any_key(): void
    {
        $this->assertSame([
            'provider' => 'osm',
            'chosen' => 'osm',
            'apiKey' => null,
            'tiles' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            'attribution' => '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            'search' => 'https://nominatim.openstreetmap.org/search',
            'script' => null,
            'language' => 'en',
        ], $this->maps()->browser());
    }

    /**
     * @return array<string,array{?string,?string,string}>
     */
    public static function choices(): array
    {
        return [
            'nothing said anywhere' => [null, null, 'osm'],
            'the site\'s' => [null, 'yandex', 'yandex'],
            'what is asked for wins' => ['google', 'yandex', 'google'],
            'openstreetmap asked over the site\'s' => ['osm', 'google', 'osm'],
            'an unknown one asked leaves the site\'s' => ['here', 'google', 'google'],
            'an empty one asked' => ['', 'yandex', 'yandex'],
            'an unknown one saved' => [null, 'here', 'osm'],
            'asked, with an unknown one saved' => ['yandex', 'here', 'yandex'],
        ];
    }

    #[DataProvider('choices')]
    public function test_the_provider_asked_for_comes_before_the_sites(?string $asked, ?string $saved, string $chosen): void
    {
        $this->settings(['provider' => $saved]);

        $this->assertSame($chosen, $this->maps()->chosen($asked));
    }

    public function test_the_sites_key_comes_before_the_configs(): void
    {
        config(['atrium.maps.yandex_api_key' => 'config-yandex', 'atrium.maps.google_api_key' => 'config-google']);

        $this->assertSame('config-yandex', $this->maps()->key('yandex'));
        $this->assertSame('config-google', $this->maps()->key('google'));

        $this->settings(['yandex_api_key' => 'saved-yandex']);

        $this->assertSame('saved-yandex', $this->maps()->key('yandex'));
        $this->assertSame('config-google', $this->maps()->key('google'));

        // An emptied one gives way to the config again.
        $this->settings(['yandex_api_key' => '']);

        $this->assertSame('config-yandex', $this->maps()->key('yandex'));
    }

    /**
     * @return array<string,array{mixed}>
     */
    public static function noKeys(): array
    {
        return [
            'not set' => [null],
            'empty' => [''],
            'switched off' => [false],
            'a list' => [['key']],
        ];
    }

    #[DataProvider('noKeys')]
    public function test_without_a_key_there_is_none(mixed $configured): void
    {
        config(['atrium.maps.yandex_api_key' => $configured]);

        $this->assertNull($this->maps()->key('yandex'));
    }

    public function test_openstreetmap_has_no_key_whatever_the_config_says(): void
    {
        config(['atrium.maps.osm_api_key' => 'made-up']);

        $this->assertNull($this->maps()->key('osm'));
    }

    public function test_only_the_key_of_the_provider_in_use_goes_to_the_browser(): void
    {
        $this->settings(['provider' => 'yandex', 'yandex_api_key' => 'fake-yandex-key', 'google_api_key' => 'fake-google-key']);

        $yandex = $this->maps()->browser();
        $this->assertSame(['yandex', 'yandex', 'fake-yandex-key', 'https://api-maps.yandex.ru/2.1/'], [$yandex['provider'], $yandex['chosen'], $yandex['apiKey'], $yandex['script']]);
        $this->assertStringNotContainsString('fake-google-key', (string) json_encode($yandex));

        $google = $this->maps()->browser('google');
        $this->assertSame(['google', 'google', 'fake-google-key', 'https://maps.googleapis.com/maps/api/js'], [$google['provider'], $google['chosen'], $google['apiKey'], $google['script']]);
        $this->assertStringNotContainsString('fake-yandex-key', (string) json_encode($google));

        $this->assertStringNotContainsString('fake-', (string) json_encode($this->maps()->browser('osm')));
    }

    public function test_a_provider_without_a_key_gives_way_to_openstreetmap(): void
    {
        $this->settings(['provider' => 'google', 'yandex_api_key' => 'fake-yandex-key']);

        $map = $this->maps()->browser();

        $this->assertSame(['osm', 'google', null, null], [$map['provider'], $map['chosen'], $map['apiKey'], $map['script']]);
    }

    public function test_the_sources_of_the_maps_may_be_moved_in_the_config(): void
    {
        config([
            'atrium.maps.osm_tiles' => '/tiles/{z}/{x}/{y}.png',
            'atrium.maps.osm_attribution' => 'Our tiles',
            'atrium.maps.osm_search' => '/search',
            'atrium.maps.yandex_script' => '/yandex.js',
            'atrium.maps.google_script' => '/google.js',
            'atrium.maps.yandex_api_key' => 'fake-yandex-key',
            'atrium.maps.google_api_key' => 'fake-google-key',
        ]);

        $map = $this->maps()->browser();
        $this->assertSame(['/tiles/{z}/{x}/{y}.png', 'Our tiles', '/search'], [$map['tiles'], $map['attribution'], $map['search']]);
        $this->assertSame('/yandex.js', $this->maps()->browser('yandex')['script']);
        $this->assertSame('/google.js', $this->maps()->browser('google')['script']);
    }

    /**
     * @return array<string,array{mixed}>
     */
    public static function noAddresses(): array
    {
        return ['not set' => [null], 'empty' => [''], 'a switch' => [false]];
    }

    #[DataProvider('noAddresses')]
    public function test_a_source_left_empty_is_the_providers_own(mixed $configured): void
    {
        config(['atrium.maps.osm_tiles' => $configured]);

        $this->assertSame('https://tile.openstreetmap.org/{z}/{x}/{y}.png', $this->maps()->browser()['tiles']);
    }

    public function test_the_map_speaks_the_language_of_the_page(): void
    {
        $this->app->setLocale('pt_BR');

        $this->assertSame('pt-BR', $this->maps()->browser()['language']);
    }

    public function test_every_site_has_its_own_provider_and_keys(): void
    {
        $other = Site::query()->create(['name' => 'Outlet', 'code' => 'outlet', 'domains' => 'outlet.test', 'is_active' => true]);
        $this->settings(['provider' => 'yandex', 'yandex_api_key' => 'main-key']);
        $this->settings(['provider' => 'google', 'google_api_key' => 'outlet-key'], $other);

        $this->assertSame(['yandex', 'main-key'], [$this->maps()->chosen(), $this->maps()->key('yandex')]);
        $this->assertNull($this->maps()->key('google'));

        app(Sites::class)->setCurrent($other);

        $this->assertSame(['google', 'outlet-key'], [$this->maps()->chosen(), $this->maps()->key('google')]);
        $this->assertNull($this->maps()->key('yandex'));
        // A field of the panel follows the site it is opened on.
        $this->assertSame('google', MapField::make('location')->toArray()['map']['provider']);
    }

    public function test_the_api_documentation_says_what_a_map_field_keeps_and_no_key(): void
    {
        $this->settings(['provider' => 'yandex', 'yandex_api_key' => 'fake-yandex-key']);

        $documentation = app(ApiDocumentation::class);
        $fields = collect($documentation->modules(['places'])['places']['fields'])->keyBy('name');

        $this->assertSame(['type' => 'string'], $fields['location']['schema']);
        $this->assertSame('Coordinates "latitude,longitude", e.g. 51.5074,-0.1278.', $fields['location']['note']);
        $this->assertSame(['type' => 'object'], $fields['delivery']['schema']);
        $this->assertStringStartsWith('A point and the area around it: {"lat": 51.5074, "lng": -0.1278, "area": ', $fields['delivery']['note']);
        $this->assertStringNotContainsString('fake-yandex-key', json_encode($documentation->openApi(['places']), JSON_THROW_ON_ERROR).$documentation->markdown(['places']));
    }
}
