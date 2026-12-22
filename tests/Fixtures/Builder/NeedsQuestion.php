<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Fixtures\Builder;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A column that names a question: the questions as they are saved must still hold it.
 */
final class NeedsQuestion implements DataAwareRule, ValidationRule
{
    /** @var array<string,mixed> */
    private array $data = [];

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $names = array_column(is_array($this->data['builder'] ?? null) ? $this->data['builder'] : [], 'name');

        if (is_string($value) && $value !== '' && ! in_array($value, $names, true)) {
            $fail("The question {$value} is gone.");
        }
    }
}
