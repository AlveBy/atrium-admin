<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Maps\Location;
use Atrium\Admin\Maps\Pin;
use Atrium\Admin\Support\RecordUrls;
use Atrium\Admin\Tests\Fixtures\Place;
use Atrium\Admin\Tests\Fixtures\Post;
use Atrium\Admin\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\ViteManifestNotFoundException;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Exceptions;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * <x-atrium::map>: the places of records on the site.
 */
final class MapComponentTest extends TestCase
{
    private string $public;

    protected function setUp(): void
    {
        parent::setUp();

        $this->public = sys_get_temp_dir().'/atrium-maps-'.uniqid();
        $this->app->usePublicPath($this->public);

        // Only the first place has a page.
        app(RecordUrls::class)->extend(static fn (Model $record): ?string => $record instanceof Place && $record->getKey() === 1 ? 'https://site.test/places/1' : null);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->public);

        parent::tearDown();
    }

    /**
     * @param  array<string,mixed>  $attributes
     */
    private function place(array $attributes = [], int $id = 1): Place
    {
        return (new Place)->forceFill($attributes + ['id' => $id, 'name' => 'Head office', 'location' => '53.9,27.56']);
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function draw(string $attributes, array $data = []): string
    {
        return trim(Blade::render("<x-atrium::map {$attributes} />", $data));
    }

    /**
     * What the browser's script reads.
     *
     * @return array<string,mixed>
     */
    private function map(string $html): array
    {
        $this->assertSame(1, preg_match('/data-atrium-map="([^"]*)"/', $html, $found), $html);

        return json_decode(html_entity_decode($found[1], ENT_QUOTES | ENT_HTML5), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * The entries of the list of places, each without its extra whitespace.
     *
     * @return array<int,string>
     */
    private function entries(string $html): array
    {
        preg_match_all('/<li>(.*?)<\/li>/s', $html, $found);

        return array_map(static fn (string $entry): string => trim((string) preg_replace('/\s+/', ' ', $entry)), $found[1]);
    }

    private function publish(): void
    {
        $this->withVite();
        (new Filesystem)->ensureDirectoryExists($this->public.'/vendor/atrium');
        file_put_contents($this->public.'/vendor/atrium/manifest.json', json_encode([
            'resources/js/maps/site.js' => ['file' => 'assets/site-fake.js', 'src' => 'resources/js/maps/site.js', 'isEntry' => true],
        ]));
    }

    public function test_a_record_is_drawn_on_the_sites_map(): void
    {
        $html = $this->draw(':record="$place"', ['place' => $this->place(['location' => ['lat' => 53.9, 'lng' => 27.56, 'address' => 'Pier 1']])]);

        $map = $this->map($html);
        $this->assertSame('osm', $map['map']['provider']);
        $this->assertSame('https://tile.openstreetmap.org/{z}/{x}/{y}.png', $map['map']['tiles']);
        $this->assertSame(15, $map['zoom']);
        $this->assertSame([['lat' => 53.9, 'lng' => 27.56, 'area' => [], 'title' => 'Head office', 'url' => 'https://site.test/places/1', 'address' => 'Pier 1']], $map['places']);
        $this->assertStringStartsWith('<div class="atrium-map-wrap" data-atrium-map="', $html);
        $this->assertStringContainsString('<div class="atrium-map" data-atrium-map-canvas role="group" aria-label="Map" style="height: 384px" hidden></div>', $html);
        $this->assertStringContainsString('<p class="atrium-map-error" data-atrium-map-error role="alert" hidden>⚠ The map did not load.</p>', $html);
        $this->assertSame(['<a href="https://site.test/places/1">Head office</a> <span>Pier 1</span>'], $this->entries($html));
        $this->assertStringContainsString('<style>', $html);
    }

    public function test_the_list_names_every_place_however_much_is_known_of_it(): void
    {
        $point = Location::from('1.5,2.5');
        $addressed = Location::from(['lat' => 3, 'lng' => 4, 'address' => 'Quay 2']);
        $this->assertNotNull($point);
        $this->assertNotNull($addressed);

        $html = $this->draw(':records="$places"', ['places' => [
            new Pin($point, 'Titled', 'https://site.test/a'),
            new Pin($point, '', 'https://site.test/b'),
            new Pin($point, 'No page'),
            new Pin($point),
            new Pin($addressed),
        ]]);

        $this->assertSame([
            '<a href="https://site.test/a">Titled</a>',
            '<a href="https://site.test/b">https://site.test/b</a>',
            'No page',
            '1.5, 2.5',
            '<span>Quay 2</span>',
        ], $this->entries($html));
        $this->assertCount(5, $this->map($html)['places']);
    }

    public function test_one_record_and_a_list_come_in_that_order_without_those_that_have_no_point(): void
    {
        $html = $this->draw(':record="$first" :records="$rest"', [
            'first' => $this->place(['name' => 'First']),
            'rest' => collect([
                $this->place(['name' => 'Nowhere', 'location' => null], 2),
                $this->place(['name' => 'Second', 'location' => ['lat' => 1, 'lng' => 2]], 3),
                $this->place(['name' => 'Garbled', 'location' => 'Minsk'], 4),
                $this->place(['name' => 'Third', 'location' => '3,4'], 5),
            ]),
        ]);

        $this->assertSame(['First', 'Second', 'Third'], array_column($this->map($html)['places'], 'title'));
        $this->assertSame(['https://site.test/places/1', null, null], array_column($this->map($html)['places'], 'url'));
    }

    /**
     * @return array<string,array{array<int,mixed>}>
     */
    public static function nothingToShow(): array
    {
        return [
            'no records' => [[]],
            'records without a point' => [[['name' => 'Nowhere', 'location' => null]]],
        ];
    }

    /**
     * @param  array<int,array<string,mixed>>  $places
     */
    #[DataProvider('nothingToShow')]
    public function test_with_no_place_nothing_is_drawn(array $places): void
    {
        $this->assertSame('', $this->draw(':records="$places"', ['places' => array_map(fn (array $one): Place => $this->place($one), $places)]));
    }

    public function test_a_model_without_a_map_field_is_left_out(): void
    {
        $plain = new class extends Model
        {
            protected $guarded = [];
        };

        $this->assertSame('', $this->draw(':records="$places"', ['places' => [
            (new Post)->forceFill(['name' => 'A post', 'location' => '1,2']),
            $plain->forceFill(['location' => '1,2']),
        ]]));
    }

    public function test_a_named_field_is_read_in_place_of_the_first_map_field(): void
    {
        $place = $this->place(['location' => '1,2', 'entrance' => '3,4']);

        $this->assertSame(1.0, (float) $this->map($this->draw(':record="$place"', ['place' => $place]))['places'][0]['lat']);
        $this->assertSame(3.0, (float) $this->map($this->draw(':record="$place" field="entrance"', ['place' => $place]))['places'][0]['lat']);
        $this->assertSame('', $this->draw(':record="$place" field="nothing"', ['place' => $place]));
    }

    public function test_a_named_field_of_any_model_is_enough(): void
    {
        $plain = new class extends Model
        {
            protected $guarded = [];
        };

        $html = $this->draw(':record="$place" field="spot"', ['place' => $plain->forceFill(['id' => 7, 'spot' => '1,2'])]);

        $this->assertSame('#7', $this->map($html)['places'][0]['title']);
    }

    public function test_the_map_takes_a_provider_of_its_own(): void
    {
        config(['atrium.maps.google_api_key' => 'fake-google-key']);

        $google = $this->map($this->draw(':record="$place" provider="google"', ['place' => $this->place()]))['map'];
        $this->assertSame(['google', 'fake-google-key'], [$google['provider'], $google['apiKey']]);

        $yandex = $this->map($this->draw(':record="$place" provider="yandex"', ['place' => $this->place()]))['map'];
        $this->assertSame(['osm', 'yandex', null], [$yandex['provider'], $yandex['chosen'], $yandex['apiKey']]);
    }

    /**
     * @return array<string,array{int,int}>
     */
    public static function zooms(): array
    {
        return ['the world' => [0, 0], 'a town' => [12, 12], 'the closest' => [19, 19], 'closer' => [25, 19], 'below' => [-3, 0]];
    }

    #[DataProvider('zooms')]
    public function test_the_zoom_stays_within_the_maps_range(int $asked, int $drawn): void
    {
        $this->assertSame($drawn, $this->map($this->draw(':record="$place" :zoom="$zoom"', ['place' => $this->place(), 'zoom' => $asked]))['zoom']);
    }

    public function test_the_height_the_name_and_the_attributes_are_the_pages(): void
    {
        $html = $this->draw(':record="$place" :height="480" label="Our &quot;shops&quot;" class="wide" id="shops"', ['place' => $this->place()]);

        $this->assertStringStartsWith('<div class="atrium-map-wrap wide" id="shops" data-atrium-map="', $html);
        $this->assertStringContainsString('style="height: 480px"', $html);
        $this->assertStringContainsString('aria-label="Our &amp;quot;shops&amp;quot;"', $html);
    }

    public function test_nothing_a_record_says_becomes_markup(): void
    {
        $html = $this->draw(':record="$place" :label="$label"', [
            'place' => $this->place(['name' => '"><script>alert(1)</script>', 'location' => ['lat' => 1, 'lng' => 2, 'address' => '<img src=x>']]),
            'label' => '"><b>',
        ]);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('aria-label="&quot;&gt;&lt;b&gt;"', $html);
        $this->assertSame('"><script>alert(1)</script>', $this->map($html)['places'][0]['title']);
        $this->assertSame('<img src=x>', $this->map($html)['places'][0]['address']);
    }

    public function test_the_script_and_the_styles_come_once_however_many_maps_a_page_has(): void
    {
        $this->publish();

        $html = Blade::render('<x-atrium::map :record="$place" /><x-atrium::map :record="$place" />', ['place' => $this->place()]);

        $this->assertSame(2, substr_count($html, 'data-atrium-map-canvas'));
        $this->assertSame(1, substr_count($html, '<style>'));
        $this->assertSame(1, substr_count($html, '<script type="module"'));
        $this->assertStringContainsString('vendor/atrium/assets/site-fake.js', $html);
    }

    public function test_a_page_without_a_place_loads_no_script(): void
    {
        $this->publish();

        $this->assertStringNotContainsString('site-fake.js', Blade::render('<p>Hello</p><x-atrium::map :records="[]" />'));
    }

    public function test_without_published_assets_the_page_keeps_its_list(): void
    {
        Exceptions::fake();
        $this->withVite();

        $html = $this->draw(':record="$place"', ['place' => $this->place()]);

        $this->assertStringNotContainsString('<script', $html);
        $this->assertSame(['<a href="https://site.test/places/1">Head office</a>'], $this->entries($html));
        Exceptions::assertReported(ViteManifestNotFoundException::class);
    }

    public function test_a_pin_of_a_record_is_its_place_its_title_and_its_page(): void
    {
        $urls = app(RecordUrls::class);
        $pin = Pin::of($this->place(), 'location', $urls);

        $this->assertNotNull($pin);
        $this->assertSame(['lat' => 53.9, 'lng' => 27.56, 'area' => [], 'title' => 'Head office', 'url' => 'https://site.test/places/1', 'address' => ''], $pin->toArray());
        $this->assertNull(Pin::of($this->place(['location' => 'nowhere']), 'location', $urls));
    }
}
