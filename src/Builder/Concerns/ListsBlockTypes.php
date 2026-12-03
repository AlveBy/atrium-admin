<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Builder\Concerns;

/**
 * Something made of sections of the tree (docs/site-builder.md) that names
 * the types of its blocks: a landing template, a section of the library.
 */
trait ListsBlockTypes
{
    /**
     * The types of its blocks, one for each block.
     *
     * @return array<int,string>
     */
    public function blockTypes(): array
    {
        $types = [];

        foreach ($this->sections as $section) {
            foreach ($section['columns'] as $column) {
                foreach ($column['blocks'] as $block) {
                    $types[] = $block['type'];
                }
            }
        }

        return $types;
    }
}
