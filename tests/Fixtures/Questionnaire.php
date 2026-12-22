<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Fixtures;

use Atrium\Admin\Columns\TextColumn;
use Atrium\Admin\Contracts\Administrable;
use Atrium\Admin\Contracts\Previewable;
use Atrium\Admin\Fields\FormBuilderField;
use Atrium\Admin\Fields\TextField;
use Atrium\Admin\Tests\Fixtures\Builder\NeedsQuestion;
use Atrium\Admin\Traits\InteractsWithAdmin;
use Atrium\Admin\Traits\Translatable;
use Closure;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Database\Eloquent\Model;

/**
 * A module with a list of questions the form editor can change: its texts
 * beside them (one per language, one plain), a column whose rule reads the
 * questions, and the places it stands in, which the tests set.
 */
final class Questionnaire extends Model implements Administrable, Previewable
{
    use InteractsWithAdmin, Translatable;

    /** @var (Closure(self):array<int,array<string,string>>)|null */
    public static ?Closure $places = null;

    public static bool $editable = true;

    protected $table = 'questionnaires';

    protected $fillable = ['name', 'builder', 'caption', 'thanks', 'must_have'];

    /** @var array<int,string> */
    protected array $translatable = ['caption', 'thanks'];

    protected function casts(): array
    {
        return ['builder' => 'array'];
    }

    public static function reset(): void
    {
        self::$places = null;
        self::$editable = true;
    }

    public static function getAdminLabel(): string
    {
        return 'Questionnaires';
    }

    public static function getAdministrationFields(): array
    {
        $builder = FormBuilderField::make('builder')
            ->label('Questions')
            ->types(['text' => 'Text', 'select' => 'List'])
            ->choiceTypes(['select'])
            ->alongside(['caption', 'thanks'])
            ->checkedWith(['must_have']);

        if (self::$places !== null) {
            $builder->usedIn(self::$places);
        }

        return [
            TextField::make('name')->label('Title')->required(),
            TextField::make('caption')->label('Caption'),
            TextField::make('thanks')->label('Thanks'),
            $builder->readonly(! self::$editable),
            TextField::make('must_have')->label('Needed question')->rules([new NeedsQuestion]),
        ];
    }

    public static function getAdministrationListColumns(): array
    {
        return [TextColumn::make('name')->label('Title')];
    }

    public function adminPreview(string $language): Renderable
    {
        $names = implode(',', array_column($this->builder ?? [], 'name'));
        $caption = $this->getTranslation('caption', $language, false);
        $thanks = $this->getTranslation('thanks', $language, false);

        return new class("<html><head></head><body>{$names}|{$caption}|{$thanks}</body></html>") implements Renderable
        {
            public function __construct(private readonly string $html) {}

            public function render(): string
            {
                return $this->html;
            }
        };
    }
}
