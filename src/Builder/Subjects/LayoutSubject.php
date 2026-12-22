<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Builder\Subjects;

use Atrium\Admin\Builder\Layout;
use Atrium\Admin\Builder\LayoutValidator;
use Atrium\Admin\Contracts\Administrable;
use Atrium\Admin\Fields\Field;
use Atrium\Admin\Fields\LayoutField;
use Illuminate\Database\Eloquent\Model;

/**
 * The tree of a layout field: the page editor.
 */
final readonly class LayoutSubject implements Subject
{
    public function __construct(private LayoutField $layout) {}

    public function field(): Field
    {
        return $this->layout;
    }

    public function name(): string
    {
        return $this->layout->getName();
    }

    public function published(Model&Administrable $record): mixed
    {
        return $record->getAttribute($this->layout->getColumn());
    }

    public function fingerprint(mixed $value): string
    {
        return Layout::fingerprint($value);
    }

    public function problem(mixed $value, Model&Administrable $record, mixed $published, bool $complete): ?array
    {
        if ($value === null) {
            return null;
        }

        $validator = app(LayoutValidator::class);
        $problem = $validator->problem($value, $published, $complete, $record);

        return $problem === null ? null : ['message' => $problem, 'node' => $validator->failedAt()];
    }

    public function written(mixed $value): array
    {
        return [$this->layout->getName() => $value];
    }

    public function apply(Model&Administrable $record, mixed $value): void
    {
        $record->setAttribute($this->layout->getColumn(), $value);
    }

    public function inVersion(array $values): bool
    {
        return array_key_exists($this->layout->getName(), $values);
    }

    public function ofVersion(array $values): mixed
    {
        return $values[$this->layout->getName()];
    }
}
