<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Maps;

use Atrium\Admin\Fields\SelectField;
use Atrium\Admin\Fields\TextField;
use Atrium\Admin\Modules\ModuleSettings;

/**
 * The "Maps" screen of the panel: every site chooses its provider and keeps
 * its keys, encrypted.
 */
final class MapSettings extends ModuleSettings
{
    /** What a key of either provider is made of: it goes into a script's address. */
    private const KEY = 'regex:/\A[A-Za-z0-9_\-]+\z/';

    public bool $perSite = true;

    public function fields(): array
    {
        $fields = [
            SelectField::make('provider')->label(__('atrium::maps.provider'))
                ->options(Maps::names())
                ->default(Maps::OSM)
                ->required()
                ->hint(__('atrium::maps.provider_hint')),
        ];

        foreach ($this->secrets() as $name) {
            $fields[] = TextField::make($name)->label(__("atrium::maps.{$name}"))
                ->maxLength(200)
                ->rules(self::KEY)
                ->hint(__('atrium::maps.key_hint'));
        }

        return $fields;
    }

    public function secrets(): array
    {
        return ['yandex_api_key', 'google_api_key'];
    }

    public function description(): string
    {
        return __('atrium::maps.description');
    }
}
