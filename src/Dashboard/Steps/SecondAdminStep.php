<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Dashboard\Steps;

use Atrium\Admin\Dashboard\FirstStep;
use Atrium\Admin\Models\AdminUser;

/**
 * Someone besides the first administrator can sign in: a site run by one
 * account is locked when its owner loses the password or leaves.
 */
final class SecondAdminStep extends FirstStep
{
    public function label(): string
    {
        return __('atrium::dashboard.first_steps.steps.second_admin');
    }

    public function where(): string
    {
        return __('atrium::menu.administrators');
    }

    public function url(): ?string
    {
        return $this->routeIfAllowed('admin.users.create');
    }

    public function isDone(): bool
    {
        return AdminUser::query()->count() > 1;
    }
}
