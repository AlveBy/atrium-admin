<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Fixtures\FirstSteps;

use Atrium\Admin\Dashboard\FirstStep;

/** A step whose screen the panel does not have. */
final class NowhereStep extends FirstStep
{
    public function label(): string
    {
        return 'Nowhere';
    }

    public function where(): string
    {
        return 'Nowhere';
    }

    public function url(): ?string
    {
        return $this->routeIfAllowed('admin.no-such-screen');
    }

    public function isDone(): bool
    {
        return false;
    }
}
