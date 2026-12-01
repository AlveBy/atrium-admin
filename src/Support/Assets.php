<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Support;

use Illuminate\Foundation\Vite;
use Illuminate\Foundation\ViteManifestNotFoundException;
use Illuminate\Support\HtmlString;

/**
 * Script and style tags of the prebuilt bundle.
 *
 * The bundle is published to public/vendor/atrium by `atrium:install`. While
 * developing Atrium itself, `npm run dev` inside packages/admin writes a hot
 * file there and the tags point to the Vite dev server instead.
 *
 * A clone of the application's Vite: the original keeps its own build
 * directory and hot file, and `withoutVite()` in tests still applies.
 */
final class Assets
{
    public const BUILD_DIRECTORY = 'vendor/atrium';

    /**
     * @param  string  $entry  the admin application, unless another script of the bundle is asked for
     */
    public static function tags(string $entry = 'resources/js/app.js'): HtmlString
    {
        $vite = (clone app(Vite::class))
            ->useBuildDirectory(self::BUILD_DIRECTORY)
            ->useHotFile(public_path(self::BUILD_DIRECTORY.'/hot'));

        try {
            return $vite([$entry]);
        } catch (ViteManifestNotFoundException $e) {
            throw new ViteManifestNotFoundException(
                'Atrium assets are not published. Run `php artisan atrium:install` (or `php artisan vendor:publish --tag=atrium-assets --force`). A checkout of the main branch has no built admin: build it first with `npm ci && npm run build` in packages/admin, or install from the stable branch.',
                previous: $e,
            );
        }
    }
}
