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
 * The site is confirmed in at least one search engine's tools for site
 * owners: Google Search Console, Yandex Webmaster or Bing Webmaster.
 */
final class SearchEnginesStep extends FirstStep
{
    public function __construct(private readonly Sites $sites) {}

    public function label(): string
    {
        return __('atrium::dashboard.first_steps.steps.search_engines');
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

        return filled($site->google_verification) || filled($site->yandex_verification) || filled($site->bing_verification);
    }
}
