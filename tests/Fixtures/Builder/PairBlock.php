<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Fixtures\Builder;

use Atrium\Admin\Builder\BlockType;
use Atrium\Admin\Fields\TextField;

/**
 * A block type with two settings that must differ, which no field can tell
 * by itself.
 */
final class PairBlock extends BlockType
{
    /** @var list<array<array-key,mixed>> the settings it was asked about */
    public array $asked = [];

    public function label(): string
    {
        return 'Pair';
    }

    public function view(): string
    {
        return 'fixtures::pair';
    }

    public function fields(): array
    {
        return [
            TextField::make('first')->label('First')->required()->rules(['string', 'max:5']),
            TextField::make('second')->label('Second')->rules(['string', 'max:5']),
            TextField::make('title')->label('Title'),
        ];
    }

    public function translatable(): array
    {
        return ['title'];
    }

    public function settingsProblem(array $settings): ?string
    {
        $this->asked[] = $settings;

        return $settings['first'] === ($settings['second'] ?? null) ? 'The two are the same.' : null;
    }
}
