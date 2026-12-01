<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Fields;

use Atrium\Admin\Maps\Location;
use Atrium\Admin\Maps\Maps;

/**
 * A place on a map: a point put and dragged with the mouse or found by its
 * address, and with area() a polygon around it. The map is the one of the
 * site's "Maps" settings (OpenStreetMap without any) unless osm(), yandex()
 * or google() says otherwise.
 *
 * Keeps "55.7558,37.6173"; an area, or a value that was an object already,
 * `{"lat": …, "lng": …, "area": [[lat, lng], …], "address": …}`, for which the
 * model casts the attribute to `array`. Read either with
 * Atrium\Admin\Maps\Location::from().
 */
class MapField extends Field
{
    protected ?string $mapType = null;

    protected float $defaultLat = 55.7558;

    protected float $defaultLng = 37.6173;

    protected int $defaultZoom = 10;

    protected bool $searchEnabled = true;

    protected bool $areaEnabled = false;

    public function getType(): string
    {
        return 'map';
    }

    /**
     * The provider of this field's map (osm, yandex, google) in place of the site's.
     */
    public function mapType(string $type): static
    {
        $this->mapType = $type;

        return $this;
    }

    /**
     * Use OpenStreetMap
     */
    public function osm(): static
    {
        return $this->mapType(Maps::OSM);
    }

    /**
     * Use Yandex maps
     */
    public function yandex(): static
    {
        return $this->mapType(Maps::YANDEX);
    }

    /**
     * Use Google maps
     */
    public function google(): static
    {
        return $this->mapType(Maps::GOOGLE);
    }

    /**
     * Set default center coordinates
     */
    public function defaultCenter(float $lat, float $lng): static
    {
        $this->defaultLat = $lat;
        $this->defaultLng = $lng;

        return $this;
    }

    /**
     * Set default zoom
     */
    public function defaultZoom(int $zoom): static
    {
        $this->defaultZoom = $zoom;

        return $this;
    }

    /**
     * Enable/disable address search
     */
    public function searchEnabled(bool $enabled = true): static
    {
        $this->searchEnabled = $enabled;

        return $this;
    }

    /**
     * Let a polygon be drawn too. The column has to keep an object: JSON, with
     * the attribute cast to `array`.
     */
    public function area(bool $enabled = true): static
    {
        $this->areaEnabled = $enabled;

        return $this;
    }

    protected function getFieldProps(): array
    {
        return [
            'map' => app(Maps::class)->browser($this->mapType),
            'defaultLat' => $this->defaultLat,
            'defaultLng' => $this->defaultLng,
            'defaultZoom' => $this->defaultZoom,
            'searchEnabled' => $this->searchEnabled,
            'areaEnabled' => $this->areaEnabled,
        ];
    }

    public function getValidationRules(?FieldContext $context = null): array
    {
        // No type rule on purpose. The value is "lat,lng" or an object
        // {lat, lng, …}: rows migrated from Bitrix are plain comma strings
        // ('61.79862,34.368981') even though the models cast the attribute to
        // 'array'. An `array` rule here would make every one of those records
        // unsavable, and a `string` rule would reject the object.
        return parent::getValidationRules($context);
    }

    /**
     * A JSON object as an array; "lat,lng", which is no JSON, stays the string
     * it is; any other text holds no point.
     */
    public function transformValue(mixed $value): mixed
    {
        if (is_string($value)) {
            return json_decode($value, true) ?? (Location::from($value) === null ? null : $value);
        }

        return $value;
    }
}
