<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\History;

use Atrium\Admin\Api\ApiResources;
use Atrium\Admin\Models\Activity;
use Atrium\Admin\Models\AdminUser;
use Atrium\Admin\Support\Sites;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The activity log as one administrator may read it: the entries of the site
 * they work with and of the modules all sites share, of the modules their
 * roles open. The log screen and the dashboard's "Recently edited" read it
 * the same way.
 */
final class ActivityFeed
{
    public function __construct(
        private readonly ApiResources $resources,
        private readonly Sites $sites,
        private readonly ActivityLog $log,
    ) {}

    /**
     * The entries of the site the panel works with and of the shared
     * modules, newest first.
     *
     * @return Builder<Activity>
     */
    public function entries(): Builder
    {
        $site = $this->sites->current()->id;

        return Activity::query()
            ->where(static fn (Builder $query) => $query->whereNull('site_id')->orWhere('site_id', $site))
            ->orderByDesc('id');
    }

    /**
     * The modules whose history this administrator may read: those that keep
     * one and that they may view.
     *
     * @return array<string,string> key => label
     */
    public function modules(): array
    {
        $user = auth()->guard((string) config('atrium.auth.guard', 'admin'))->user();
        $modules = [];

        foreach ($this->resources->modules() as $key => $model) {
            if ($this->log->enabledFor($model) && (! $user instanceof AdminUser || $user->hasAdminPermission("{$key}.view"))) {
                $modules[$key] = $this->resources->label($key);
            }
        }

        natcasesort($modules);

        return $modules;
    }

    /**
     * Ids of the listed records that are still there, by module: one query a
     * module.
     *
     * @param  Collection<int,Activity>  $entries
     * @return array<string,array<int,mixed>>
     */
    public function existing(Collection $entries): array
    {
        $existing = [];

        foreach ($entries->groupBy('module') as $module => $group) {
            $model = $this->resources->modules()[$module];
            $existing[$module] = $model::query()->whereKey($group->pluck('record_id')->all())->pluck((new $model)->getKeyName())->all();
        }

        return $existing;
    }
}
