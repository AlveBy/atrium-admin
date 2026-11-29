<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Http\Controllers;

use Atrium\Admin\Builder\LandingTemplateCopy;
use Atrium\Admin\Builder\LandingTemplates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The tree an empty page starts with when a template is chosen for it. Nothing
 * of the page is saved here: the editor keeps the tree as the page's draft,
 * the form of a new page with the rest of the form. The pictures of the
 * template are copied to the uploads disk, so the route asks for a role that
 * may write something, as uploading does.
 */
final class LandingTemplateController extends Controller
{
    public function __invoke(Request $request, LandingTemplates $templates, LandingTemplateCopy $copy): JsonResponse
    {
        $data = $request->validate(['template' => ['required', 'string']]);
        $template = $templates->get($data['template']);

        abort_if($template === null, 404, __('atrium::builder.templates.unknown'));

        return response()->json(['tree' => $copy->of($template)]);
    }
}
