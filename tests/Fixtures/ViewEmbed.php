<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Fixtures;

use Atrium\Admin\Embeds\Embed;
use Atrium\Admin\Models\AdminUser;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;

/**
 * An embed drawn by a view, as a form is: its style is marked @once. The
 * view of the item "broken" fails in the middle of a loop of its own; the
 * item "fallback" draws that one, catches the failure and answers in text.
 */
final class ViewEmbed implements Embed
{
    public function label(): string
    {
        return 'View';
    }

    public function available(): bool
    {
        return true;
    }

    public function permitted(?AdminUser $user): bool
    {
        return true;
    }

    public function options(string $search): array
    {
        return [];
    }

    public function labels(array $ids): array
    {
        return [];
    }

    public function render(string $id): string
    {
        if ($id === 'fallback') {
            try {
                return $this->draw('broken');
            } catch (ViewException) {
                return '<aside>FALLBACK</aside>';
            }
        }

        return $this->draw($id);
    }

    private function draw(string $id): string
    {
        return Blade::render(
            '@once<style>.view {}</style>@endonce<aside>VIEW {{ $id }}@foreach ([1, 2, 3] as $part){{ $id === "broken" ? throw new \RuntimeException("broken view") : "" }}@endforeach</aside>',
            ['id' => $id],
        );
    }
}
