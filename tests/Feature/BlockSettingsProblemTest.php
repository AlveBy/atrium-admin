<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Builder\BlockTypes;
use Atrium\Admin\Builder\LayoutValidator;
use Atrium\Admin\Facades\Hook;
use Atrium\Admin\Tests\Fixtures\Builder\PairBlock;
use Atrium\Admin\Tests\TestCase;

/**
 * What a block type says about settings that are each in order but do not go
 * together.
 */
final class BlockSettingsProblemTest extends TestCase
{
    private PairBlock $block;

    protected function setUp(): void
    {
        parent::setUp();

        $this->block = new PairBlock;
        Hook::register(BlockTypes::REGISTRY, 'pair', $this->block);
    }

    /**
     * @param  array<array-key,mixed>  $settings
     * @return array<string,mixed>
     */
    private static function tree(array $settings): array
    {
        return ['version' => 1, 'sections' => [['id' => 's1', 'columns' => [['id' => 'c1', 'blocks' => [
            ['id' => 'b1', 'type' => 'pair', 'settings' => $settings],
        ]]]]]];
    }

    public function test_it_is_told_with_the_place_of_the_block(): void
    {
        $validator = app(LayoutValidator::class);
        $settings = ['first' => 'a', 'second' => 'a', 'title' => ['en' => 'Hi']];

        $this->assertSame(
            'Section 1, column 1, block 1 (Pair): The two are the same.',
            $validator->problem(self::tree($settings)),
        );
        $this->assertSame('b1', $validator->failedAt());
        // The translatable ones arrive as they are stored.
        $this->assertSame([$settings], $this->block->asked);
    }

    public function test_settings_that_go_together_pass(): void
    {
        $this->assertNull(app(LayoutValidator::class)->problem(self::tree(['first' => 'a', 'second' => 'b'])));
        $this->assertCount(1, $this->block->asked);
    }

    public function test_a_field_that_is_wrong_by_itself_is_told_first(): void
    {
        $this->assertStringContainsString('Second', (string) app(LayoutValidator::class)->problem(self::tree(['first' => 'a', 'second' => 'toolong'])));
        $this->assertStringContainsString('First', (string) app(LayoutValidator::class)->problem(self::tree([])));
        $this->assertSame([], $this->block->asked);
    }

    public function test_a_draft_and_a_block_that_is_stored_as_it_is_are_not_asked_about(): void
    {
        $tree = self::tree(['first' => 'a', 'second' => 'a']);
        $validator = app(LayoutValidator::class);

        $this->assertNull($validator->problem($tree, complete: false));
        $this->assertNull($validator->problem($tree, $tree));
        $this->assertSame([], $this->block->asked);
        // Changed since it was stored: asked again.
        $this->assertNotNull($validator->problem($tree, self::tree(['first' => 'a', 'second' => 'b'])));
    }
}
