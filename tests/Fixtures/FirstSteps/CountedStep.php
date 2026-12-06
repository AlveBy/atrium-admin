<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Fixtures\FirstSteps;

use Atrium\Admin\Dashboard\FirstStep;

/** A step that counts how often it is built and is done when told so. */
final class CountedStep extends FirstStep
{
    public static int $built = 0;

    public static bool $done = false;

    public function __construct()
    {
        self::$built++;
    }

    public function label(): string
    {
        return 'Counted';
    }

    public function where(): string
    {
        return 'Somewhere';
    }

    public function url(): ?string
    {
        return $this->routeIfAllowed('admin.posts.edit', 5);
    }

    public function isDone(): bool
    {
        return self::$done;
    }
}
