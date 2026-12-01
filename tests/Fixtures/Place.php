<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Fixtures;

use Atrium\Admin\Contracts\Administrable;
use Atrium\Admin\Fields\MapField;
use Atrium\Admin\Fields\TextField;
use Atrium\Admin\Traits\InteractsWithAdmin;
use Illuminate\Database\Eloquent\Model;

/**
 * A place with two points and an area, for the maps. Nothing saves it.
 */
final class Place extends Model implements Administrable
{
    use InteractsWithAdmin;

    protected $guarded = [];

    public static function getAdminLabel(): string
    {
        return 'Places';
    }

    public static function getAdministrationFields(): array
    {
        return [
            TextField::make('name')->label('Name'),
            MapField::make('location')->label('Location'),
            MapField::make('entrance')->label('Entrance'),
            MapField::make('delivery')->label('Delivery')->area(),
        ];
    }

    public static function getAdministrationListColumns(): array
    {
        return [];
    }
}
