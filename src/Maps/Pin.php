<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Maps;

use Atrium\Admin\History\ActivityLog;
use Atrium\Admin\Support\RecordUrls;
use Illuminate\Database\Eloquent\Model;

/**
 * One place on a site's map: where it is, what its balloon says and the page
 * it links to.
 */
final readonly class Pin
{
    public function __construct(
        public Location $location,
        public string $title = '',
        public ?string $url = null,
    ) {}

    /**
     * A record's place, read from one of its map fields; null when the field
     * holds no point.
     */
    public static function of(Model $record, string $field, RecordUrls $urls): ?self
    {
        $location = Location::from($record->getAttribute($field));

        return $location === null ? null : new self($location, ActivityLog::titleOf($record), $urls->url($record));
    }

    /**
     * @return array{lat:float,lng:float,area:array<int,array{0:float,1:float}>,title:string,url:?string,address:string}
     */
    public function toArray(): array
    {
        return $this->location->toArray() + ['title' => $this->title, 'url' => $this->url, 'address' => $this->location->address];
    }
}
