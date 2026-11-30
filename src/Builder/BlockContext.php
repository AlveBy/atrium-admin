<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Builder;

/**
 * Where a block is on the page being drawn, and the other blocks of that
 * page: a filter reads the settings of the filter blocks, a picture of a card
 * is asked for in the width of its column.
 */
final class BlockContext
{
    /**
     * @param  int  $span  the columns of the grid the block's column takes
     * @param  array<int,array{id:string,type:string,settings:array<array-key,mixed>}>  $blocks  every block of the page, in its order, with the settings as they are stored
     */
    public function __construct(
        public readonly string $id,
        public readonly int $span,
        private readonly array $blocks,
    ) {}

    /**
     * The settings of the page's blocks of a type, by block id.
     *
     * @return array<string,array<array-key,mixed>>
     */
    public function settingsOf(string $type): array
    {
        $found = [];

        foreach ($this->blocks as $block) {
            if ($block['type'] === $type) {
                $found[$block['id']] = $block['settings'];
            }
        }

        return $found;
    }
}
