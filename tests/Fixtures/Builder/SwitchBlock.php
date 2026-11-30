<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Fixtures\Builder;

use Atrium\Admin\Builder\BlockType;
use Atrium\Admin\Builder\SearchesRecords;
use Atrium\Admin\Fields\NumberField;
use Atrium\Admin\Fields\SelectField;
use Atrium\Admin\Fields\TextField;
use Illuminate\Validation\Rule;

/**
 * A block type whose further settings depend on its "kind", and which has
 * records to search.
 */
final class SwitchBlock extends BlockType implements SearchesRecords
{
    /** @var array<int,string> the variants whose fields were made */
    public array $made = [];

    /**
     * @param  array<int,string>  $kinds
     */
    public function __construct(private readonly array $kinds = ['text', '7']) {}

    public function label(): string
    {
        return 'Switch';
    }

    public function view(): string
    {
        return 'fixtures::switch';
    }

    public function fields(): array
    {
        return [
            SelectField::make('kind')->label('Kind')->options(array_combine($this->kinds, $this->kinds))->required()->rules([Rule::in($this->kinds)]),
            TextField::make('common')->label('Common')->rules(['string', 'max:5']),
        ];
    }

    public function variantBy(): ?string
    {
        return 'kind';
    }

    public function variants(): array
    {
        $variants = [];

        foreach ($this->kinds as $kind) {
            $variants[$kind] = function () use ($kind): array {
                $this->made[] = $kind;

                return $kind === 'text'
                    ? [TextField::make('title')->label('Title')->required(), NumberField::make('length')->label('Length')]
                    : [NumberField::make('count')->label('Count')];
            };
        }

        return $variants;
    }

    public function translatable(): array
    {
        return ['title'];
    }

    public function searchRecords(string $source, string $text, int $page): ?array
    {
        return in_array($source, $this->kinds, true)
            ? ['data' => [['value' => 1, 'label' => "{$source}/{$text}/{$page}"]], 'more' => false]
            : null;
    }
}
