<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Dashboard\Steps;

use Atrium\Admin\Dashboard\FirstStep;
use Atrium\Admin\Support\Sites;
use Illuminate\Support\Str;

/**
 * The site answers at an address of its own, not at the computer it was
 * installed on: one of its domains is neither localhost, nor an IP address,
 * nor a name kept for tests (.test, .local, .localhost, .example, .invalid).
 */
final class SiteDomainStep extends FirstStep
{
    private const LOCAL_ENDINGS = ['.test', '.local', '.localhost', '.example', '.invalid'];

    public function __construct(private readonly Sites $sites) {}

    public function label(): string
    {
        return __('atrium::dashboard.first_steps.steps.site_domain');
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
        foreach ($this->sites->current()->domains ?? [] as $domain) {
            if (! $this->isLocal($domain)) {
                return true;
            }
        }

        return false;
    }

    /** Site keeps its domains lowercase, without a port, and checked to be domain names or IPv4 addresses. */
    private function isLocal(string $domain): bool
    {
        return $domain === 'localhost'
            || filter_var($domain, FILTER_VALIDATE_IP) !== false
            || Str::endsWith($domain, self::LOCAL_ENDINGS);
    }
}
