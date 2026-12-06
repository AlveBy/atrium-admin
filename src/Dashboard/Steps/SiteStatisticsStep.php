<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Dashboard\Steps;

use Atrium\Admin\Dashboard\FirstStep;
use Atrium\Admin\Support\Sites;

/**
 * Visits are counted: the site has a Google tag or a Yandex Metrica counter.
 */
final class SiteStatisticsStep extends FirstStep
{
    public function __construct(private readonly Sites $sites) {}

    public function label(): string
    {
        return __('atrium::dashboard.first_steps.steps.site_statistics');
    }

    public function where(): string
    {
        return __('atrium::menu.sites');
    }

    public function url(): ?string
    {
        return $this->routeIfAllowed('admin.sites.edit', $this->sites->current()->id);
    }

    public function isDone(): bool
    {
        $site = $this->sites->current();

        return filled($site->google_tag_id) || filled($site->yandex_metrika_id);
    }
}
