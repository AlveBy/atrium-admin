<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Maps;

/**
 * Where something is: a point, and an area when one was drawn around it. Read
 * with from() whatever a MapField keeps — "55.7558,37.6173" (the records
 * migrated from Bitrix too) or `{"lat": …, "lng": …, "area": …, "address": …}`:
 *
 *     $location = Location::from($store->location);
 */
final readonly class Location
{
    private const NUMBER = '-?\d+(?:\.\d+)?';

    /**
     * @param  array<int,array{0:float,1:float}>  $area  the corners of a polygon as latitude and longitude, at least three; empty without one
     */
    private function __construct(
        public float $latitude,
        public float $longitude,
        public array $area,
        public string $address,
    ) {}

    /**
     * Null for a value that holds no point on Earth.
     */
    public static function from(mixed $value): ?self
    {
        if (is_string($value)) {
            $value = self::decode($value);
        }

        $point = self::point($value);

        if (! is_array($value) || $point === null) {
            return null;
        }

        $address = $value['address'] ?? null;

        return new self($point[0], $point[1], self::corners($value['area'] ?? null), is_string($address) ? trim($address) : '');
    }

    /**
     * The point and the area as the browser's map takes them.
     *
     * @return array{lat:float,lng:float,area:array<int,array{0:float,1:float}>}
     */
    public function toArray(): array
    {
        return ['lat' => $this->latitude, 'lng' => $this->longitude, 'area' => $this->area];
    }

    private static function decode(string $value): mixed
    {
        // Some old rows were stored with their JSON quotes baked in.
        $pair = '/^('.self::NUMBER.')\s*,\s*('.self::NUMBER.')$/';

        if (preg_match($pair, trim($value, " \t\n\r\""), $match) === 1) {
            return [$match[1], $match[2]];
        }

        return json_decode($value, true);
    }

    /**
     * Latitude and longitude of `{lat, lng}`, `{latitude, longitude}` or a
     * pair, or null.
     *
     * @return array{0:float,1:float}|null
     */
    private static function point(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $latitude = $value['lat'] ?? $value['latitude'] ?? $value[0] ?? null;
        $longitude = $value['lng'] ?? $value['lon'] ?? $value['longitude'] ?? $value[1] ?? null;

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        $latitude = (float) $latitude;
        $longitude = (float) $longitude;

        return abs($latitude) <= 90 && abs($longitude) <= 180 ? [$latitude, $longitude] : null;
    }

    /**
     * The corners of an area; none when one of them is no point or there are
     * fewer than three.
     *
     * @return array<int,array{0:float,1:float}>
     */
    private static function corners(mixed $area): array
    {
        if (! is_array($area)) {
            return [];
        }

        $corners = [];

        foreach ($area as $value) {
            $corner = self::point($value);

            if ($corner === null) {
                return [];
            }

            $corners[] = $corner;
        }

        return count($corners) < 3 ? [] : $corners;
    }
}
