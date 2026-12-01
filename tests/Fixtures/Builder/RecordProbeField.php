<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Fixtures\Builder;

use Atrium\Admin\Fields\FieldContext;
use Atrium\Admin\Fields\TextField;
use Closure;

/**
 * A text that is taken only when it is the title of the record whose tree it
 * is in.
 */
final class RecordProbeField extends TextField
{
    public function getValidationRules(?FieldContext $context = null): array
    {
        $title = $context?->record?->getAttribute('name') ?? '';

        return [...parent::getValidationRules($context), function (string $attribute, mixed $value, Closure $fail) use ($context, $title): void {
            if ($value !== $title) {
                $fail("{$context?->context}: the title is \"{$title}\".");
            }
        }];
    }
}
