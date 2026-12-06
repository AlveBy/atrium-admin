<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Dashboard\Gadgets;

use Atrium\Admin\Auth\Permissions;
use Atrium\Admin\Dashboard\Gadget;
use Atrium\Admin\History\ActivityFeed;
use Atrium\Admin\Models\Activity;
use Atrium\Admin\Models\AdminUser;
use Illuminate\Support\Facades\Route;

/**
 * "Recently edited": the records last changed in any module, from the
 * activity log — each once, with what happened, who did it and when, and a
 * link back to its form while the record is there. It shows the modules
 * this administrator may open, as the log itself does.
 */
final class RecentChangesGadget extends Gadget
{
    /** How many log entries are read to find `count` different records. */
    private const LOOK_BACK = 50;

    public function __construct(array $options = [], private ?ActivityFeed $feed = null)
    {
        parent::__construct($options);
        $this->feed ??= app(ActivityFeed::class);
    }

    public function component(): string
    {
        return 'RecentChangesGadget';
    }

    public function title(): string
    {
        return (string) $this->option('title', __('atrium::dashboard.recent_changes.title'));
    }

    public function width(): string
    {
        return $this->option('width', 'half') === 'full' ? 'full' : 'half';
    }

    public function isVisible(): bool
    {
        return parent::isVisible() && (bool) config('atrium.history.enabled') && $this->feed->modules() !== [];
    }

    public function data(): array
    {
        return [
            'items' => $this->items(),
            'allUrl' => $this->logUrl(),
        ];
    }

    /**
     * @return list<array{id:int,module:string,title:string|null,url:string|null,event:string,who:string|null,mine:bool,at:string}>
     */
    private function items(): array
    {
        $modules = $this->feed->modules();
        $count = max(1, min((int) $this->option('count', 6), 20));

        $entries = $this->feed->entries()
            ->whereIn('module', array_keys($modules))
            ->limit(self::LOOK_BACK)
            ->get()
            ->unique(static fn (Activity $entry): string => $entry->module.'#'.$entry->record_id)
            ->take($count)
            ->values();

        $existing = $this->feed->existing($entries);
        $me = $this->userId();

        return $entries->map(static fn (Activity $entry): array => [
            'id' => $entry->id,
            'module' => $modules[$entry->module],
            'title' => $entry->record_title,
            'url' => in_array($entry->record_id, $existing[$entry->module]) ? route("admin.{$entry->module}.edit", $entry->record_id) : null,
            'event' => $entry->event,
            'who' => $entry->admin_name,
            'mine' => $me !== null && $entry->admin_user_id === $me,
            'at' => $entry->created_at->toIso8601String(),
        ])->all();
    }

    /** The whole log, when this administrator may open it. */
    private function logUrl(): ?string
    {
        $user = auth()->guard((string) config('atrium.auth.guard', 'admin'))->user();

        if (! Route::has('admin.activity.index') || ! $user instanceof AdminUser || ! app(Permissions::class)->allowsRoute($user, 'admin.activity.index')) {
            return null;
        }

        return route('admin.activity.index');
    }

    private function userId(): ?int
    {
        $user = auth()->guard((string) config('atrium.auth.guard', 'admin'))->user();

        return $user instanceof AdminUser ? $user->id : null;
    }
}
