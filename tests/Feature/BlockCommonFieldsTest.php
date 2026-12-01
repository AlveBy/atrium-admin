<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Builder\BlockTypes;
use Atrium\Admin\Builder\Layout;
use Atrium\Admin\Builder\LayoutValidator;
use Atrium\Admin\Facades\Hook;
use Atrium\Admin\Fields\Field;
use Atrium\Admin\Fields\FieldContext;
use Atrium\Admin\Fields\LayoutField;
use Atrium\Admin\Fields\TextField;
use Atrium\Admin\Tests\Fixtures\Builder\NoteBlock;
use Atrium\Admin\Tests\Fixtures\Builder\RecordProbeField;
use Atrium\Admin\Tests\Fixtures\Builder\SwitchBlock;
use Atrium\Admin\Tests\Fixtures\Landing;
use Atrium\Admin\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

/**
 * The settings every block gets whatever its type, and the record whose tree
 * they are checked in.
 */
final class BlockCommonFieldsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('atrium.resources', [Landing::class]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Hook::register(BlockTypes::REGISTRY, 'note', new NoteBlock);
        Hook::register(BlockTypes::REGISTRY, 'switch', new SwitchBlock);
    }

    private function probe(): void
    {
        Hook::register(BlockTypes::FIELDS, 'probe', static fn (): Field => RecordProbeField::make('probe')->label('Probe'));
    }

    /**
     * @param  array<array-key,mixed>  $settings
     * @return array<string,mixed>
     */
    private static function tree(array $settings, string $type = 'note'): array
    {
        return ['version' => 1, 'sections' => [['id' => 's1', 'columns' => [['id' => 'c1', 'blocks' => [
            ['id' => 'b1', 'type' => $type, 'settings' => $settings],
        ]]]]]];
    }

    /**
     * @param  array<array-key,mixed>  $settings
     */
    private function problem(array $settings, ?Model $record = null, string $type = 'note'): ?string
    {
        return app(LayoutValidator::class)->problem(self::tree($settings, $type), record: $record);
    }

    private function landing(): Landing
    {
        return Landing::query()->create(['name' => 'Summer']);
    }

    public function test_the_registry_makes_a_new_field_each_time_it_is_asked(): void
    {
        $this->assertSame([], app(BlockTypes::class)->fields());

        Hook::register(BlockTypes::FIELDS, 'second', static fn (): Field => TextField::make('second'), 20);
        Hook::register(BlockTypes::FIELDS, 'first', static fn (): Field => TextField::make('first'), 10);
        // Anything but a closure is not a way to make a field.
        Hook::register(BlockTypes::FIELDS, 'junk', TextField::make('junk'));

        $fields = app(BlockTypes::class)->fields();

        $this->assertSame(['first', 'second'], array_map(static fn (Field $field): string => $field->getName(), $fields));
        $this->assertSame([0, 1], array_keys($fields));
        $this->assertNotSame($fields[0], app(BlockTypes::class)->fields()[0]);
    }

    public function test_a_block_of_any_type_takes_the_common_settings(): void
    {
        $this->assertStringContainsString('probe', (string) $this->problem(['title' => ['en' => 'Hi'], 'probe' => '']));

        $this->probe();

        $this->assertNull($this->problem(['title' => ['en' => 'Hi']]));
        $this->assertNull($this->problem(['title' => ['en' => 'Hi'], 'probe' => '']));
        // After the type's own: those are told first.
        $this->assertStringContainsString('Title', (string) $this->problem(['probe' => 'x']));
        $this->assertNull($this->problem(['kind' => '7', 'count' => 1, 'probe' => ''], type: 'switch'));
        $this->assertSame(
            'Section 1, column 1, block 1 (Switch): create: the title is "".',
            $this->problem(['kind' => '7', 'count' => 1, 'probe' => 'x'], type: 'switch'),
        );
    }

    public function test_the_common_settings_are_checked_with_the_record_of_the_tree(): void
    {
        $this->probe();
        $landing = $this->landing();

        $this->assertNull($this->problem(['title' => ['en' => 'Hi'], 'probe' => 'Summer'], $landing));
        $this->assertSame(
            'Section 1, column 1, block 1 (Note): create: the title is "Summer".',
            $this->problem(['title' => ['en' => 'Hi'], 'probe' => 'Winter'], $landing),
        );
    }

    public function test_a_record_is_not_kept_for_the_next_tree(): void
    {
        $this->probe();
        $validator = app(LayoutValidator::class);
        $tree = self::tree(['title' => ['en' => 'Hi'], 'probe' => 'Summer']);

        $this->assertNull($validator->problem($tree, record: $this->landing()));
        $this->assertNotNull($validator->problem($tree));
    }

    public function test_the_form_checks_the_tree_with_its_record(): void
    {
        $this->probe();
        $landing = $this->landing();
        $field = LayoutField::make('layout');
        $check = fn (string $value, ?Model $record): bool => Validator::make(
            ['layout' => self::tree(['title' => ['en' => 'Hi'], 'probe' => $value])],
            ['layout' => $field->getValidationRules(FieldContext::edit($record, present: true))],
        )->passes();

        $this->assertTrue($check('Summer', $landing));
        $this->assertFalse($check('Summer', null));
        $this->assertFalse($check('Winter', $landing));
    }

    public function test_publishing_and_saving_a_draft_check_the_tree_with_the_record(): void
    {
        $this->probe();
        $this->actingAs($this->admin(), 'admin');
        $landing = $this->landing();
        $step = fn (string $value): array => [
            'draft' => null,
            'force' => true,
            'tree' => self::tree(['title' => ['en' => 'Hi'], 'probe' => $value]),
            'base' => Layout::fingerprint($landing->fresh()->layout),
        ];

        $this->postJson("/admin/landings/{$landing->id}/builder/layout/publish", $step('Winter'))
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'Section 1, column 1, block 1 (Note): create: the title is "Summer".', 'node' => 'b1']);
        // A draft may be unfinished: its blocks are not checked.
        $this->putJson("/admin/landings/{$landing->id}/builder/layout/draft", $step('Winter'))->assertOk();
        $this->postJson("/admin/landings/{$landing->id}/builder/layout/publish", $step('Summer'))->assertOk();

        $this->assertSame('Summer', $landing->fresh()->layout['sections'][0]['columns'][0]['blocks'][0]['settings']['probe']);
    }

    public function test_the_editor_is_told_the_common_fields(): void
    {
        $this->assertSame([], LayoutField::make('layout')->toArray()['blockFields']);

        $this->probe();

        $props = LayoutField::make('layout')->toArray();

        $this->assertSame(['probe'], array_column($props['blockFields'], 'name'));
        $this->assertSame(['title', 'colour', 'framed'], array_column($props['types'][0]['fields'], 'name'));
    }
}
