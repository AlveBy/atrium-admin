<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Builder;

/**
 * A block type with a setting that chooses a record: the editor searches them
 * at the route `admin.site-builder.records`, with the type's key.
 */
interface SearchesRecords
{
    /**
     * One page of the records of a source whose name contains the text, or
     * whose id it is; null when there is no such source, or whoever is signed
     * in may not see it.
     *
     * @return array{data:array<int,array{value:mixed,label:mixed}>,more:bool}|null
     */
    public function searchRecords(string $source, string $text, int $page): ?array;
}
