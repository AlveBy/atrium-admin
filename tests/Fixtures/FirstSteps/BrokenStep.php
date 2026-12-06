<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Fixtures\FirstSteps;

use Atrium\Admin\Dashboard\FirstStep;

use RuntimeException;

/** A step that cannot tell whether it is done. */
final class BrokenStep extends FirstStep
{
    public function label(): string
    {
        return 'Broken';
    }

    public function where(): string
    {
        return 'Nowhere';
    }

    public function url(): string
    {
        return '/admin';
    }

    public function isDone(): bool
    {
        throw new RuntimeException('The step is broken.');
    }
}
