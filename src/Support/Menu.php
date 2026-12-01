<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Support;

use Atrium\Admin\Auth\Permissions;
use Atrium\Admin\Facades\Hook;
use Atrium\Admin\Models\AdminUser;
use Atrium\Admin\Modules\Modules;
use Atrium\Admin\Resources\ResourceRegistry;
use Illuminate\Support\Facades\Route;

/**
 * The sidebar: `atrium.menu` as written, plus every module nobody put there.
 *
 * A module added to `atrium.resources` shows up in the menu without touching
 * the menu config; listing it in `atrium.menu` only decides where and under
 * which label.
 *
 * The activity log, the trash and the maps' settings follow, and the "Modules"
 * entry (installed packages and their settings) comes last when a module
 * package is installed.
 *
 * Given an administrator, it leaves out what their roles do not open, and a
 * group whose entries are all gone.
 */
final class Menu
{
    public function __construct(
        private readonly ResourceRegistry $resources,
        private readonly Permissions $permissions,
    ) {}

    /**
     * @return array<int,array<string,mixed>>
     */
    public function items(?AdminUser $user = null): array
    {
        $menu = (array) config('atrium.menu', []);
        $listed = $this->listedRoutes($menu);

        $modules = [];

        foreach ($this->resources->all() as $key => $model) {
            $route = "admin.{$key}.index";

            if (! in_array($route, $listed, true)) {
                $modules[] = [
                    'label' => $model::getAdminLabel(),
                    'route' => $route,
                    'icon' => 'folder',
                ];
            }
        }

        // Modules go right after the first item (the dashboard), above the
        // system entries such as administrators and API tokens.
        array_splice($menu, min(1, count($menu)), 0, $modules);

        // Who changed what, in every module.
        if (Route::has('admin.activity.index') && ! in_array('admin.activity.index', $listed, true)) {
            $menu[] = ['label' => 'atrium::menu.activity', 'route' => 'admin.activity.index', 'icon' => 'clock'];
        }

        // What was deleted, to bring back.
        if (! in_array('admin.trash.index', $listed, true)) {
            $menu[] = ['label' => 'atrium::menu.trash', 'route' => 'admin.trash.index', 'icon' => 'trash'];
        }

        // The maps' providers and keys.
        if (! in_array('admin.map-settings.index', $listed, true)) {
            $menu[] = ['label' => 'atrium::maps.title', 'route' => 'admin.map-settings.index', 'icon' => 'globe'];
        }

        // The installed module packages and their settings, last.
        if (! in_array('admin.modules.index', $listed, true) && (app(Modules::class)->installed() !== [] || app(Modules::class)->disabled() !== [])) {
            $menu[] = ['label' => 'atrium::menu.modules', 'route' => 'admin.modules.index', 'icon' => 'settings'];
        }

        // Modules add, move or drop items here; permissions still apply.
        $menu = Hook::apply('atrium.admin.menu', $menu, $user);

        if ($user !== null) {
            $menu = $this->visibleTo($user, $menu);
        }

        return $this->translate($menu);
    }

    /**
     * @param  array<int,array<string,mixed>>  $items
     * @return array<int,array<string,mixed>>
     */
    private function visibleTo(AdminUser $user, array $items): array
    {
        $visible = [];

        foreach ($items as $item) {
            if (isset($item['route']) && ! $this->permissions->allowsRoute($user, (string) $item['route'])) {
                continue;
            }

            if (is_array($item['children'] ?? null)) {
                $item['children'] = $this->visibleTo($user, $item['children']);

                if ($item['children'] === [] && ! isset($item['route'])) {
                    continue;
                }
            }

            $visible[] = $item;
        }

        return $visible;
    }

    /**
     * A label in the language of the panel: a translation key is
     * translated, plain text stays as it is. So does a label that names a
     * translation file — "Articles" and lang/en/articles.php on a disk that
     * ignores case, as on macOS — for which __() answers with the whole file.
     */
    public static function translated(string $label): string
    {
        $line = __($label);

        return is_string($line) ? $line : $label;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function translate(array $items): array
    {
        return array_map(function (array $item): array {
            if (is_string($item['label'] ?? null)) {
                $item['label'] = self::translated($item['label']);
            }

            if (is_array($item['children'] ?? null)) {
                $item['children'] = $this->translate($item['children']);
            }

            return $item;
        }, $items);
    }

    /**
     * @param  array<int,array<string,mixed>>  $menu
     * @return array<int,mixed>
     */
    private function listedRoutes(array $menu): array
    {
        $routes = [];

        foreach ($menu as $item) {
            if (isset($item['route'])) {
                $routes[] = $item['route'];
            }

            foreach ($item['children'] ?? [] as $child) {
                if (isset($child['route'])) {
                    $routes[] = $child['route'];
                }
            }
        }

        return $routes;
    }
}
