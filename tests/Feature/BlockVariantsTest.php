<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Builder\BlockContext;
use Atrium\Admin\Builder\BlockType;
use Atrium\Admin\Builder\BlockTypes;
use Atrium\Admin\Builder\LayoutValidator;
use Atrium\Admin\Facades\Hook;
use Atrium\Admin\Fields\CheckboxField;
use Atrium\Admin\Fields\Field;
use Atrium\Admin\Fields\LayoutField;
use Atrium\Admin\Fields\TreeSelectField;
use Atrium\Admin\Tests\Fixtures\Builder\NoteBlock;
use Atrium\Admin\Tests\Fixtures\Builder\SwitchBlock;
use Atrium\Admin\Tests\Fixtures\Landing;
use Atrium\Admin\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Block types whose settings depend on one of them (a list of records of a
 * chosen module), what they know of their page, and the search of the
 * records a block's setting chooses from.
 */
final class BlockVariantsTest extends TestCase
{
    private SwitchBlock $switch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->switch = new SwitchBlock;
        Hook::register(BlockTypes::REGISTRY, 'switch', $this->switch);
        Hook::register(BlockTypes::REGISTRY, 'note', new NoteBlock);
    }

    /**
     * @param  array<int,Field>  $fields
     * @return array<int,string>
     */
    private static function names(array $fields): array
    {
        return array_map(static fn (Field $field): string => $field->getName(), $fields);
    }

    private function problem(mixed $settings): ?string
    {
        return app(LayoutValidator::class)->problem(['version' => 1, 'sections' => [['id' => 's1', 'columns' => [['id' => 'c1', 'blocks' => [
            ['id' => 'b1', 'type' => 'switch', 'settings' => $settings],
        ]]]]]]);
    }

    public function test_a_type_without_variants_has_its_fields_and_its_data(): void
    {
        $note = new NoteBlock;

        $this->assertNull($note->variantBy());
        $this->assertSame([], $note->variants());
        $this->assertSame(['title', 'colour', 'framed'], self::names($note->fieldsFor(['title' => 'x', '' => 'y'])));
        $this->assertSame(['title' => 'x'], $note->dataFor(['title' => 'x'], new BlockContext('b1', 12, [])));
    }

    /**
     * @return array<string,array{0:array<array-key,mixed>,1:array<int,string>,2:array<int,string>}>
     */
    public static function chosen(): array
    {
        return [
            'nothing chosen' => [[], ['kind', 'common'], []],
            'one' => [['kind' => 'text'], ['kind', 'common', 'title', 'length'], ['text']],
            'a number for a key' => [['kind' => 7], ['kind', 'common', 'count'], ['7']],
            'the same as text' => [['kind' => '7'], ['kind', 'common', 'count'], ['7']],
            'one there is none of' => [['kind' => 'video'], ['kind', 'common'], []],
            'a list' => [['kind' => ['text']], ['kind', 'common'], []],
            'a truth' => [['kind' => true], ['kind', 'common'], []],
        ];
    }

    /**
     * @param  array<array-key,mixed>  $settings
     * @param  array<int,string>  $names
     * @param  array<int,string>  $made
     */
    #[DataProvider('chosen')]
    public function test_the_fields_of_a_block_are_those_of_the_chosen_variant(array $settings, array $names, array $made): void
    {
        $this->assertSame($names, self::names($this->switch->fieldsFor($settings)));
        // Only the chosen one's fields are made.
        $this->assertSame($made, $this->switch->made);
    }

    public function test_nothing_chosen_is_the_variant_without_a_name(): void
    {
        foreach ([[], ['kind' => ''], ['kind' => null]] as $settings) {
            $switch = new SwitchBlock(['', 'text']);

            $this->assertSame(['kind', 'common', 'count'], self::names($switch->fieldsFor($settings)));
            $this->assertSame([''], $switch->made);
        }

        $this->assertSame(['kind', 'common', 'title', 'length'], self::names((new SwitchBlock(['', 'text']))->fieldsFor(['kind' => 'text'])));
        $this->assertSame(['kind', 'common'], self::names((new SwitchBlock(['', 'text']))->fieldsFor(['kind' => 'video'])));
    }

    public function test_the_settings_of_a_block_are_checked_against_the_chosen_variant(): void
    {
        $this->assertNull($this->problem(['kind' => 'text', 'title' => ['en' => 'Hi'], 'length' => 3, 'common' => 'yes']));
        $this->assertNull($this->problem(['kind' => '7', 'count' => 2]));
        $this->assertSame('Section 1, column 1, block 1 (Switch): The Title field is required.', $this->problem(['kind' => 'text']));
        $this->assertStringContainsString('Count', (string) $this->problem(['kind' => '7', 'count' => 'many']));
        // A setting of another variant is unknown to this one.
        $this->assertNotNull($this->problem(['kind' => '7', 'count' => 1, 'length' => 3]));
        $this->assertNotNull($this->problem('junk'));
    }

    public function test_a_wrong_choice_is_told_before_the_settings_that_depend_on_it(): void
    {
        $this->assertSame(
            'Section 1, column 1, block 1 (Switch): The selected Kind is invalid.',
            $this->problem(['kind' => 'video', 'length' => 3]),
        );
        $this->assertSame(
            'Section 1, column 1, block 1 (Switch): The Kind field is required.',
            $this->problem(['length' => 3]),
        );
        // A setting that is not the chooser does not come first.
        $this->assertStringContainsString('Common', (string) $this->problem(['kind' => 'text', 'title' => ['en' => 'Hi'], 'common' => 'far too long a word']));
    }

    public function test_the_editor_is_told_the_variants_of_a_type(): void
    {
        $types = array_column(LayoutField::make('layout')->toArray()['types'], null, 'type');

        $this->assertNull($types['note']['variantBy']);
        $this->assertSame('{}', json_encode($types['note']['variants']));
        $this->assertSame('kind', $types['switch']['variantBy']);
        $this->assertSame(['kind', 'common'], array_column($types['switch']['fields'], 'name'));

        $variants = json_decode((string) json_encode($types['switch']['variants']), true);

        $this->assertSame(['text', '7'], array_map(strval(...), array_keys($variants)));
        $this->assertSame(['title', 'length'], array_column($variants['text'], 'name'));
        $this->assertTrue($variants['text'][0]['translatable']);
        $this->assertArrayNotHasKey('translatable', $variants['text'][1]);
        $this->assertSame(['count'], array_column($variants['7'], 'name'));
    }

    public function test_the_editor_is_told_where_a_setting_of_a_block_opens(): void
    {
        Hook::register(BlockTypes::REGISTRY, 'opener', new class extends BlockType
        {
            public function label(): string
            {
                return 'Opener';
            }

            public function view(): string
            {
                return 'opener';
            }

            public function opens(): array
            {
                return ['target' => [3 => ['url' => '/admin/x/3', 'label' => 'Open 3', 'notice' => null]]];
            }
        });

        $types = array_column(LayoutField::make('layout')->toArray()['types'], null, 'type');

        $this->assertSame([], (new NoteBlock)->opens());
        $this->assertSame('{}', json_encode($types['note']['opens']));
        $this->assertSame(
            '{"target":{"3":{"url":"\/admin\/x\/3","label":"Open 3","notice":null}}}',
            json_encode($types['opener']['opens']),
        );
    }

    public function test_variants_with_the_keys_of_a_list_stay_a_map(): void
    {
        Hook::register(BlockTypes::REGISTRY, 'switch', new SwitchBlock(['0', '1']));

        $types = array_column(LayoutField::make('layout')->toArray()['types'], null, 'type');

        $this->assertStringStartsWith('{"0":[', (string) json_encode($types['switch']['variants']));
    }

    public function test_a_block_knows_where_it_is_and_what_else_the_page_has(): void
    {
        $context = new BlockContext('b2', 6, [
            ['id' => 'b1', 'type' => 'filter', 'settings' => ['a' => 1]],
            ['id' => 'b2', 'type' => 'list', 'settings' => []],
            ['id' => 'b3', 'type' => 'filter', 'settings' => ['a' => 2]],
        ]);

        $this->assertSame(['b2', 6], [$context->id, $context->span]);
        $this->assertSame(['b1' => ['a' => 1], 'b3' => ['a' => 2]], $context->settingsOf('filter'));
        $this->assertSame([], $context->settingsOf('map'));
    }

    public function test_the_fields_a_source_of_records_is_read_from_can_be_asked(): void
    {
        $this->assertNull(CheckboxField::make('a')->getCheckedValue());
        $this->assertSame('Y', CheckboxField::make('a')->checkedValue('Y')->getCheckedValue());

        $plain = TreeSelectField::make('section_id');

        $this->assertNull($plain->getModelClass());
        $this->assertFalse($plain->isMultiple());

        $tree = TreeSelectField::make('section_id')->model(Landing::class)->displayColumn('title')->valueColumn('code')->parentColumn('above')->multiple();

        $this->assertSame(
            [Landing::class, 'title', 'code', 'above', true],
            [$tree->getModelClass(), $tree->getDisplayColumn(), $tree->getValueColumn(), $tree->getParentColumn(), $tree->isMultiple()],
        );
    }

    public function test_the_editor_searches_the_records_of_a_block_setting(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->getJson(route('admin.site-builder.records', ['type' => 'switch', 'source' => 'text', 'q' => 'word', 'page' => 3]))
            ->assertOk()
            ->assertExactJson(['data' => [['value' => 1, 'label' => 'text/word/3']], 'more' => false]);
        $this->getJson(route('admin.site-builder.records', ['type' => 'switch', 'source' => 'text']))
            ->assertOk()
            ->assertJsonPath('data.0.label', 'text//1');
    }

    /**
     * @return array<string,array{0:array<string,string>}>
     */
    public static function nothingToSearch(): array
    {
        return [
            'no such source' => [['type' => 'switch', 'source' => 'video']],
            'a type that chooses no record' => [['type' => 'note', 'source' => 'text']],
            'no such type' => [['type' => 'price', 'source' => 'text']],
            'nothing asked' => [[]],
        ];
    }

    /**
     * @param  array<string,string>  $query
     */
    #[DataProvider('nothingToSearch')]
    public function test_a_search_with_nothing_to_search_is_not_found(array $query): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->getJson(route('admin.site-builder.records', $query))->assertNotFound();
    }

    public function test_a_guest_searches_nothing(): void
    {
        $this->getJson(route('admin.site-builder.records', ['type' => 'switch', 'source' => 'text']))->assertUnauthorized();
    }
}
