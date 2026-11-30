<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Http\Controllers;

use Atrium\Admin\Builder\BlockTypes;
use Atrium\Admin\Builder\SearchesRecords;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The records a block's setting chooses from, a page at a time, as a link
 * field's search answers. The block type decides who may see them.
 */
final class BlockRecordsController extends Controller
{
    public function __invoke(Request $request, BlockTypes $types): JsonResponse
    {
        $type = $types->get($request->string('type')->value());
        $found = $type instanceof SearchesRecords
            ? $type->searchRecords($request->string('source')->value(), $request->string('q')->value(), $request->integer('page', 1))
            : null;

        abort_if($found === null, 404);

        return response()->json($found);
    }
}
