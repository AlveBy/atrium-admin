<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Fixtures;

use Atrium\Admin\Contracts\KeepsOwnValue;
use Atrium\Admin\Fields\Field;
use Atrium\Admin\Fields\FieldContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A record's words, a row each in a table of their own. "forbidden" is
 * refused only once the old rows are gone, so a refusal shows whether the
 * whole save is taken back.
 */
final class KeywordsField extends Field implements KeepsOwnValue
{
    public function getType(): string
    {
        return 'keywords';
    }

    /**
     * @return array<int,mixed>
     */
    public function getValidationRules(?FieldContext $context = null): array
    {
        return [...$this->baseValidationRules($context), 'array', 'list', 'max:3'];
    }

    public function readValue(Model $record): array
    {
        return DB::table('post_keywords')->where('post_id', $record->getKey())->orderBy('word')->pluck('word')->all();
    }

    public function writeValue(Model $record, mixed $value): void
    {
        DB::table('post_keywords')->where('post_id', $record->getKey())->delete();

        foreach ((array) $value as $word) {
            if ($word === 'forbidden') {
                throw ValidationException::withMessages([$this->getName() => 'This word is taken.']);
            }

            DB::table('post_keywords')->insert(['post_id' => $record->getKey(), 'word' => $word]);
        }
    }

    public function valueSchema(): array
    {
        return ['schema' => ['type' => 'array', 'items' => ['type' => 'string']], 'note' => 'The record\'s words.'];
    }
}
