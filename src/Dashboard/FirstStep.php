<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Dashboard;

use Atrium\Admin\Auth\Permissions;
use Atrium\Admin\Models\AdminUser;
use Illuminate\Support\Facades\Route;

/**
 * One step of the dashboard's "First steps": something a new site needs that
 * the panel can tell is done, and the screen where it is done.
 *
 * The panel registers its own and a module adds its own the same way:
 *
 *     Hook::register('atrium.ui.first-steps', 'shop.payment', PaymentStep::class);
 *
 * A step the administrator cannot do (url() is null: their roles do not open
 * that screen) is left out of their list.
 */
abstract class FirstStep
{
    /** What to do, as a short instruction: "Connect the site's own domain". */
    abstract public function label(): string;

    /** Where it is done: the name of the section in the menu. */
    abstract public function where(): string;

    /** The screen where it is done, or null when this administrator may not open it. */
    abstract public function url(): ?string;

    abstract public function isDone(): bool;

    /**
     * @return array{label:string,where:string,url:string|null,done:bool}
     */
    public function toArray(): array
    {
        return [
            'label' => $this->label(),
            'where' => $this->where(),
            'url' => $this->url(),
            'done' => $this->isDone(),
        ];
    }

    /**
     * The address of a panel route, when it exists and the signed-in
     * administrator's roles open it.
     *
     * @param  array<string,mixed>|int|string  $parameters
     */
    protected function routeIfAllowed(string $name, array|int|string $parameters = []): ?string
    {
        if (! Route::has($name)) {
            return null;
        }

        $user = auth()->guard((string) config('atrium.auth.guard', 'admin'))->user();

        if (! $user instanceof AdminUser || ! app(Permissions::class)->allowsRoute($user, $name)) {
            return null;
        }

        return route($name, $parameters);
    }
}
