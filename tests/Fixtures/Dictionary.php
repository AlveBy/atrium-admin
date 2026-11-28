<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Fixtures;

use Atrium\Admin\Columns\TextColumn;
use Atrium\Admin\Contracts\Administrable;
use Atrium\Admin\Fields\NumberField;
use Atrium\Admin\Fields\SeoPreviewField;
use Atrium\Admin\Fields\TextField;
use Atrium\Admin\Traits\InteractsWithAdmin;
use Illuminate\Database\Eloquent\Model;

/**
 * A post with two fields that keep their own rows, one on both forms and one
 * on the form of a new record only, and a preview of its page.
 */
final class Dictionary extends Model implements Administrable
{
    use InteractsWithAdmin;

    protected $table = 'posts';

    protected $fillable = ['name', 'sort'];

    public static function getAdminLabel(): string
    {
        return 'Dictionaries';
    }

    public static function getAdministrationFields(): array
    {
        return [
            TextField::make('name')->label('Name')->required(),
            NumberField::make('sort')->label('Sort'),
            KeywordsField::make('keywords')->label('Keywords'),
            KeywordsField::make('first_words')->label('First words')->onlyOnCreate(),
            SeoPreviewField::make('seo_preview')->label('Preview')->model(self::class)->address('name'),
        ];
    }

    public static function getAdministrationListColumns(): array
    {
        return [TextColumn::make('name')->label('Name')];
    }
}
