<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Unit\Maps;

use Atrium\Admin\Maps\Location;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LocationTest extends TestCase
{
    /**
     * @return array<string,array{mixed,float,float}>
     */
    public static function points(): array
    {
        return [
            'the field\'s own string' => ['55.7558,37.6173', 55.7558, 37.6173],
            'a Bitrix value' => ['61.79862,34.368981', 61.79862, 34.368981],
            'with spaces' => [" -33.9 ,\t151.2 \n", -33.9, 151.2],
            'with its JSON quotes baked in' => ['"53.9,27.56"', 53.9, 27.56],
            'whole degrees' => ['1,2', 1.0, 2.0],
            'one corner of the globe' => ['90,180', 90.0, 180.0],
            'the other' => ['-90,-180', -90.0, -180.0],
            'JSON' => ['{"lat":53.9,"lng":27.56}', 53.9, 27.56],
            'JSON of a pair' => ['[53.9, 27.56]', 53.9, 27.56],
            'an object' => [['lat' => 1.5, 'lng' => 2.5], 1.5, 2.5],
            'numbers as text' => [['lat' => '1.5', 'lng' => '2.5'], 1.5, 2.5],
            'long names' => [['latitude' => 1, 'longitude' => 2], 1.0, 2.0],
            'lon' => [['lat' => 1, 'lon' => 2], 1.0, 2.0],
            'a pair' => [[1, 2], 1.0, 2.0],
            'lat and lng come first' => [['lat' => 1, 'latitude' => 2, 0 => 3, 'lng' => 4, 'lon' => 5, 'longitude' => 6, 1 => 7], 1.0, 4.0],
            'then latitude and lon' => [['latitude' => 2, 0 => 3, 'lon' => 5, 'longitude' => 6, 1 => 7], 2.0, 5.0],
            'then longitude before the pair' => [[0 => 3, 'longitude' => 6, 1 => 7], 3.0, 6.0],
        ];
    }

    #[DataProvider('points')]
    public function test_a_point_is_read_however_it_was_kept(mixed $value, float $latitude, float $longitude): void
    {
        $location = Location::from($value);

        $this->assertNotNull($location);
        $this->assertSame($latitude, $location->latitude);
        $this->assertSame($longitude, $location->longitude);
        $this->assertSame([], $location->area);
        $this->assertSame('', $location->address);
    }

    /**
     * @return array<string,array{mixed}>
     */
    public static function notPoints(): array
    {
        return [
            'nothing' => [null],
            'empty' => [''],
            'a name' => ['Petrozavodsk'],
            'one number' => ['61.79862'],
            'three numbers' => ['1,2,3'],
            'something before' => ['x1,2'],
            'something after' => ['1,2x'],
            'too far north' => ['90.0001,0'],
            'too far south' => ['-90.0001,0'],
            'too far east' => ['0,180.0001'],
            'too far west' => ['0,-180.0001'],
            'a number' => [48],
            'a switch' => [true],
            'JSON of text' => ['"Petrozavodsk"'],
            'JSON of a number' => ['48'],
            'an empty object' => [[]],
            'no longitude' => [['lat' => 1]],
            'no latitude' => [['lng' => 1]],
            'words for degrees' => [['lat' => 'north', 'lng' => 2]],
            'words for the other' => [['lat' => 1, 'lng' => 'east']],
            'an empty form' => [['lat' => '', 'lng' => '']],
        ];
    }

    #[DataProvider('notPoints')]
    public function test_what_holds_no_point_on_earth_is_nothing(mixed $value): void
    {
        $this->assertNull(Location::from($value));
    }

    public function test_an_area_and_an_address_come_with_the_point(): void
    {
        $location = Location::from([
            'lat' => 1,
            'lng' => 2,
            'area' => [[1, 2], ['lat' => '3', 'lng' => 4], ['latitude' => 5, 'longitude' => 6]],
            'address' => '  Pier 1 ',
        ]);

        $this->assertNotNull($location);
        $this->assertSame([[1.0, 2.0], [3.0, 4.0], [5.0, 6.0]], $location->area);
        $this->assertSame('Pier 1', $location->address);
        $this->assertSame(['lat' => 1.0, 'lng' => 2.0, 'area' => [[1.0, 2.0], [3.0, 4.0], [5.0, 6.0]]], $location->toArray());
    }

    public function test_an_area_is_read_from_json_too(): void
    {
        $location = Location::from('{"lat":1,"lng":2,"area":[[1,2],[3,4],[5,6],[7,8]]}');

        $this->assertSame([[1.0, 2.0], [3.0, 4.0], [5.0, 6.0], [7.0, 8.0]], $location?->area);
    }

    /**
     * @return array<string,array{mixed}>
     */
    public static function notAreas(): array
    {
        return [
            'none' => [null],
            'text' => ['around'],
            'two corners' => [[[1, 2], [3, 4]]],
            'a corner that is no point' => [[[1, 2], [3, 4], [5, 6], 'here']],
            'a corner off the globe' => [[[1, 2], [3, 4], [91, 6], [7, 8]]],
            'corners written as two digits' => [['12', '34', '56']],
        ];
    }

    #[DataProvider('notAreas')]
    public function test_a_polygon_needs_three_corners_that_are_all_points(mixed $area): void
    {
        $location = Location::from(['lat' => 1, 'lng' => 2, 'area' => $area]);

        $this->assertSame([], $location?->area);
    }

    public function test_an_address_that_is_no_text_is_left_out(): void
    {
        $this->assertSame('', Location::from(['lat' => 1, 'lng' => 2, 'address' => ['Pier 1']])?->address);
    }
}
