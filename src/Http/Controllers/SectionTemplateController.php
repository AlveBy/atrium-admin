<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Http\Controllers;

use Atrium\Admin\Builder\LandingTemplateCopy;
use Atrium\Admin\Builder\SectionLibrary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The sections a page gets from the section library: a copy of the one
 * chosen, which the editor puts where it was asked to. Nothing of the page is
 * saved here. The pictures of the section are copied to the uploads disk, so
 * the route asks for a role that may write something, as uploading does.
 */
final class SectionTemplateController extends Controller
{
    public function __invoke(Request $request, SectionLibrary $library, LandingTemplateCopy $copy): JsonResponse
    {
        $data = $request->validate(['section' => ['required', 'string']]);
        $section = $library->get($data['section']);

        abort_if($section === null, 404, __('atrium::builder.sections.unknown'));

        return response()->json(['sections' => $copy->sections($section->sections, $section->files)]);
    }
}
