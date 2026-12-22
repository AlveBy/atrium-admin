<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Builder\Subjects;

use Atrium\Admin\Builder\Layout;
use Atrium\Admin\Contracts\Administrable;
use Atrium\Admin\Fields\Field;
use Atrium\Admin\Fields\FormBuilderField;
use Atrium\Admin\Transfer\RecordWriter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The fields of a form (a FormBuilderField) with the columns that stand on
 * the form beside them. The value is an array of attributes of the record:
 *
 *     ['builder' => [fields…], 'button_label' => ['en' => 'Send'], 'success_message' => ['en' => 'Thank you']]
 *
 * which is also what the module's form is given when it is published. A field
 * that is not in the database yet has no `id`; it may have a `key` instead,
 * which only the editor and its preview use (the form's own list of fields
 * marks its items `_key`; both are left out when the value is written).
 */
final readonly class FormSubject implements Subject
{
    public function __construct(private FormBuilderField $builder) {}

    public function field(): Field
    {
        return $this->builder;
    }

    public function builder(): FormBuilderField
    {
        return $this->builder;
    }

    public function name(): string
    {
        return $this->builder->getName();
    }

    public function published(Model&Administrable $record): mixed
    {
        $value = [$this->name() => $record->getAttribute($this->name())];

        foreach ($this->builder->alongsideColumns() as $column) {
            // The texts are kept per language, as JSON.
            $value[$column] = (array) json_decode((string) ($record->getAttributes()[$column] ?? ''), true);
        }

        return $value;
    }

    public function fingerprint(mixed $value): string
    {
        return Layout::fingerprint($value);
    }

    public function problem(mixed $value, Model&Administrable $record, mixed $published, bool $complete): ?array
    {
        $validator = Validator::make(is_array($value) ? $value : [], $this->builder->draftRules(), [], [$this->name() => $this->builder->getLabel()]);

        if ($validator->fails()) {
            return ['message' => $validator->errors()->first(), 'node' => null];
        }

        if (! $complete) {
            return null;
        }

        // What the module's form says to the same values, as it would on a save.
        $kept = [];

        foreach ($this->builder->checkedWithNames() as $name) {
            $kept[$name] = $record->getAttribute($name);
        }

        $problems = (new RecordWriter($record::class))->check([...$kept, ...$this->written($value)], true, $record);

        return $problems === [] ? null : ['message' => $problems[0], 'node' => null];
    }

    public function written(mixed $value): array
    {
        $written = [];

        foreach ([$this->name(), ...$this->builder->alongsideColumns()] as $name) {
            $written[$name] = $value[$name];
        }

        // The editor's own mark of a field not saved yet is not the module's.
        $written[$this->name()] = array_map(static fn (array $item): array => Arr::except($item, ['key', '_key']), $written[$this->name()]);

        return $written;
    }

    /**
     * @throws ValidationException when the value is not a sound one: a
     *                             preview is drawn only from fields that are
     */
    public function apply(Model&Administrable $record, mixed $value): void
    {
        $problem = $this->problem($value, $record, null, false);

        if ($problem !== null) {
            throw ValidationException::withMessages(['tree' => $problem['message']]);
        }

        foreach ([$this->name(), ...$this->builder->alongsideColumns()] as $name) {
            $record->setAttribute($name, $value[$name]);
        }
    }

    public function inVersion(array $values): bool
    {
        return array_key_exists($this->name(), $values);
    }

    public function ofVersion(array $values): mixed
    {
        $version = [$this->name() => $values[$this->name()]];

        foreach ($this->builder->alongsideColumns() as $column) {
            $version[$column] = $values[$column] ?? [];
        }

        return $version;
    }
}
