<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Maps;

use Atrium\Admin\Modules\Settings;

/**
 * Which maps the panel and the site draw, and with whose key: the settings of
 * the "Maps" screen (MapSettings) for the current site, with the keys of
 * `atrium.maps` in the config for those left empty. A provider that needs a
 * key there is none of gives way to OpenStreetMap.
 */
final class Maps
{
    /** The key of the maps' settings (`maps.provider`). */
    public const MODULE = 'maps';

    public const OSM = 'osm';

    public const YANDEX = 'yandex';

    public const GOOGLE = 'google';

    public const PROVIDERS = [self::OSM, self::YANDEX, self::GOOGLE];

    /**
     * Where the browser takes maps from, unless `atrium.maps` says otherwise.
     */
    private const SOURCES = [
        'osm_tiles' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        'osm_attribution' => '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        'osm_search' => 'https://nominatim.openstreetmap.org/search',
        'yandex_script' => 'https://api-maps.yandex.ru/2.1/',
        'google_script' => 'https://maps.googleapis.com/maps/api/js',
    ];

    public function __construct(private readonly Settings $settings) {}

    /**
     * The names of the providers to choose from, by provider.
     *
     * @return array<string,string>
     */
    public static function names(): array
    {
        $names = [];

        foreach (self::PROVIDERS as $provider) {
            $names[$provider] = __("atrium::maps.providers.{$provider}");
        }

        return $names;
    }

    /**
     * The provider asked for, or the site's when none (or an unknown one) is.
     */
    public function chosen(?string $asked = null): string
    {
        foreach ([$asked, $this->settings->get(self::MODULE.'.provider')] as $provider) {
            if (in_array($provider, self::PROVIDERS, true)) {
                return $provider;
            }
        }

        return self::OSM;
    }

    /**
     * The key of a provider: the site's, else the config's; null for none.
     */
    public function key(string $provider): ?string
    {
        if ($provider === self::OSM) {
            return null;
        }

        $name = $provider.'_api_key';
        $key = $this->settings->get(self::MODULE.'.'.$name) ?: config('atrium.maps.'.$name);

        return is_string($key) && $key !== '' ? $key : null;
    }

    /**
     * What a map in the browser is drawn with. `chosen` differs from
     * `provider` when the chosen one has no key. Only the key of the provider
     * in use is given out.
     *
     * @return array{provider:string,chosen:string,apiKey:?string,tiles:string,attribution:string,search:string,script:?string,language:string}
     */
    public function browser(?string $asked = null): array
    {
        $chosen = $this->chosen($asked);
        $key = $this->key($chosen);
        $provider = $key === null ? self::OSM : $chosen;

        return [
            'provider' => $provider,
            'chosen' => $chosen,
            'apiKey' => $key,
            'tiles' => $this->from('osm_tiles'),
            'attribution' => $this->from('osm_attribution'),
            'search' => $this->from('osm_search'),
            'script' => $provider === self::OSM ? null : $this->from($provider.'_script'),
            'language' => str_replace('_', '-', app()->getLocale()),
        ];
    }

    private function from(string $source): string
    {
        $address = config('atrium.maps.'.$source);

        return is_string($address) && $address !== '' ? $address : self::SOURCES[$source];
    }
}
