<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Builder\BlockType;
use Atrium\Admin\Builder\BlockTypes;
use Atrium\Admin\Builder\LandingTemplateCopy;
use Atrium\Admin\Builder\SectionLibrary;
use Atrium\Admin\Builder\SectionTemplate;
use Atrium\Admin\Facades\Hook;
use Atrium\Admin\Fields\LayoutField;
use Atrium\Admin\Fields\TextField;
use Atrium\Admin\Models\AdminRole;
use Atrium\Admin\Models\AdminUser;
use Atrium\Admin\Tests\Fixtures\Billboard;
use Atrium\Admin\Tests\Fixtures\Builder\NoteBlock;
use Atrium\Admin\Tests\TestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The section library of the page editor: the registries of sections and
 * categories, what is offered, the request the editor takes a copy of a
 * section with and what the field shows.
 */
final class SectionLibraryTest extends TestCase
{
    private const URL = '/admin/site-builder/section';

    private const SHAPES = '<svg xmlns="http://www.w3.org/2000/svg" width="4" height="3"/>';

    private string $directory;

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('atrium.resources', [Billboard::class]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Billboard::reset();
        Storage::fake('public');
        Hook::register(BlockTypes::REGISTRY, 'note', new NoteBlock);

        $this->directory = sys_get_temp_dir().'/atrium-sections-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($this->directory);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        Billboard::reset();

        parent::tearDown();
    }

    private function file(string $name, string $contents = self::SHAPES): string
    {
        File::put("{$this->directory}/{$name}", $contents);

        return "{$this->directory}/{$name}";
    }

    /**
     * A section of one column of the blocks given.
     *
     * @param  array<int,array{type:string,settings?:array<string,mixed>}>  $blocks
     * @param  array<string,string>  $files
     */
    private function section(string $category = 'about', array $blocks = [['type' => 'note', 'settings' => ['title' => 'Hello']]], array $files = [], string $name = 'Story'): SectionTemplate
    {
        return new SectionTemplate($category, $name, $this->file("{$name}.svg"), [['settings' => ['tone' => 'tinted'], 'columns' => [['blocks' => $blocks]]]], files: $files);
    }

    /**
     * A block type of its own, which works or does not.
     */
    private function type(bool $available): BlockType
    {
        return new class($available) extends BlockType
        {
            public function __construct(private readonly bool $works) {}

            public function label(): string
            {
                return 'Switch';
            }

            public function view(): string
            {
                return 'fixtures::switch';
            }

            public function fields(): array
            {
                return [TextField::make('image')];
            }

            public function available(): bool
            {
                return $this->works;
            }
        };
    }

    /**
     * @param  array<int,string>  $permissions
     */
    private function editor(array $permissions): AdminUser
    {
        $editor = AdminUser::query()->create(['name' => 'Editor', 'email' => 'editor@example.com', 'password' => 'secret-password', 'is_active' => true]);
        $editor->roles()->attach(AdminRole::query()->create(['name' => 'Editors', 'permissions' => $permissions]));

        return $editor->fresh();
    }

    private function library(): SectionLibrary
    {
        return app(SectionLibrary::class);
    }

    // ---- the registries ----

    public function test_the_categories_are_names_in_the_order_of_the_registry(): void
    {
        Hook::register(SectionLibrary::CATEGORIES, 'team', 'Team', 20);
        Hook::register(SectionLibrary::CATEGORIES, 'about', 'acme::sections.about', 10);
        Hook::register(SectionLibrary::CATEGORIES, 'broken', ['name' => 'Broken'], 30);

        $this->assertSame(['about' => 'acme::sections.about', 'team' => 'Team'], $this->library()->categories());
    }

    public function test_the_sections_that_work_in_a_category_that_is_there_are_offered_in_the_order_of_the_registry(): void
    {
        Hook::register(BlockTypes::REGISTRY, 'working', $this->type(true));
        Hook::register(BlockTypes::REGISTRY, 'switched-off', $this->type(false));
        Hook::register(SectionLibrary::CATEGORIES, 'about', 'About', 10);
        Hook::register(SectionLibrary::CATEGORIES, '7', 'Seven', 20);
        $second = $this->section(blocks: [['type' => 'note'], ['type' => 'working']]);
        $first = $this->section('7');
        $empty = new SectionTemplate('about', 'Nothing yet', $this->file('empty.svg'), []);

        Hook::register(SectionLibrary::REGISTRY, 'second', $second, 20);
        Hook::register(SectionLibrary::REGISTRY, 'first', $first, 10);
        Hook::register(SectionLibrary::REGISTRY, 'empty', $empty, 30);
        Hook::register(SectionLibrary::REGISTRY, 'no-such-category', $this->section('unheard'), 40);
        Hook::register(SectionLibrary::REGISTRY, 'no-such-block', $this->section(blocks: [['type' => 'note'], ['type' => 'unheard']]), 50);
        Hook::register(SectionLibrary::REGISTRY, 'block-is-off', $this->section(blocks: [['type' => 'switched-off']]), 60);
        Hook::register(SectionLibrary::REGISTRY, 'not-a-section', ['category' => 'about'], 70);

        $this->assertSame(['first' => $first, 'second' => $second, 'empty' => $empty], $this->library()->all());
        $this->assertSame($second, $this->library()->get('second'));

        foreach (['no-such-category', 'no-such-block', 'block-is-off', 'not-a-section', 'unheard'] as $key) {
            $this->assertNull($this->library()->get($key), $key);
        }
    }

    public function test_a_section_lists_the_type_of_each_of_its_blocks(): void
    {
        $section = new SectionTemplate('about', 'Story', 'preview.svg', [
            ['columns' => [['blocks' => [['type' => 'text'], ['type' => 'button']]], ['blocks' => []]]],
            ['columns' => [['blocks' => [['type' => 'map']]]]],
        ]);

        $this->assertSame(['text', 'button', 'map'], $section->blockTypes());
        $this->assertSame(['about', 'Story', 'preview.svg', '', []], [$section->category, $section->name, $section->picture, $section->description, $section->files]);
    }

    // ---- the copy ----

    public function test_the_copy_is_the_sections_with_ids_and_pictures_of_their_own(): void
    {
        $picture = $this->file('hero.svg');
        $sections = app(LandingTemplateCopy::class)->sections(
            [['settings' => ['tone' => 'tinted'], 'columns' => [['blocks' => [['type' => 'note', 'settings' => ['title' => 'Hello', 'colour' => 'picture:hero']]]]]]],
            ['picture:hero' => $picture],
        );
        $path = 'landing/'.hash('sha256', self::SHAPES).'.svg';

        $this->assertCount(1, $sections);
        $this->assertMatchesRegularExpression('/^s[A-Za-z0-9]{16}$/D', $sections[0]['id']);
        $this->assertSame(['tone' => 'tinted'], $sections[0]['settings']);
        $this->assertSame(['title' => ['en' => 'Hello'], 'colour' => "/storage/{$path}"], $sections[0]['columns'][0]['blocks'][0]['settings']);
        $this->assertSame([$path], Storage::disk('public')->allFiles());
        $this->assertSame([], app(LandingTemplateCopy::class)->sections([], []));
    }

    // ---- taking one ----

    public function test_the_editor_is_given_a_copy_of_the_section_it_chose(): void
    {
        Hook::register(SectionLibrary::CATEGORIES, 'about', 'About');
        Hook::register(SectionLibrary::REGISTRY, 'story', $this->section(), 10);
        Hook::register(SectionLibrary::REGISTRY, 'other', $this->section(blocks: [['type' => 'note', 'settings' => ['title' => 'Other']]], name: 'Other'), 20);
        $this->actingAs($this->admin(), 'admin');

        $response = $this->postJson(self::URL, ['section' => 'other'])->assertOk();

        $this->assertSame(['sections'], array_keys($response->json()));
        $this->assertCount(1, $response->json('sections'));
        $this->assertSame(['tone' => 'tinted'], $response->json('sections.0.settings'));
        $this->assertSame(['en' => 'Other'], $response->json('sections.0.columns.0.blocks.0.settings.title'));
        $this->assertSame(0, Billboard::query()->count());
    }

    /**
     * @return array<string,array{string}>
     */
    public static function sectionsThatAreNotThere(): array
    {
        return ['never registered' => ['unheard'], 'of a category that is not registered' => ['lost'], 'of a block that is not registered' => ['broken']];
    }

    #[DataProvider('sectionsThatAreNotThere')]
    public function test_a_section_that_is_not_offered_is_not_found(string $key): void
    {
        $files = ['picture:hero' => $this->file('hero.svg')];
        Hook::register(SectionLibrary::CATEGORIES, 'about', 'About');
        Hook::register(SectionLibrary::REGISTRY, 'story', $this->section(files: $files));
        Hook::register(SectionLibrary::REGISTRY, 'lost', $this->section('unheard', files: $files));
        Hook::register(SectionLibrary::REGISTRY, 'broken', $this->section(blocks: [['type' => 'unheard']], files: $files));
        $this->actingAs($this->admin(), 'admin');

        $this->postJson(self::URL, ['section' => $key])
            ->assertNotFound()
            ->assertJsonPath('message', 'This section is not available any more. Reload the page.');
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /**
     * @return array<string,array{array<string,mixed>}>
     */
    public static function requestsThatNameNoSection(): array
    {
        return [
            'nothing' => [[]],
            'an empty name' => [['section' => '']],
            'a list' => [['section' => ['story']]],
            'a number' => [['section' => 5]],
        ];
    }

    /**
     * @param  array<string,mixed>  $data
     */
    #[DataProvider('requestsThatNameNoSection')]
    public function test_a_request_has_to_name_the_section(array $data): void
    {
        Hook::register(SectionLibrary::CATEGORIES, 'about', 'About');
        Hook::register(SectionLibrary::REGISTRY, 'story', $this->section());
        $this->actingAs($this->admin(), 'admin');

        $this->postJson(self::URL, $data)->assertUnprocessable()->assertJsonValidationErrors('section');
    }

    public function test_a_guest_takes_no_section(): void
    {
        Hook::register(SectionLibrary::CATEGORIES, 'about', 'About');
        Hook::register(SectionLibrary::REGISTRY, 'story', $this->section(files: ['picture:hero' => $this->file('hero.svg')]));

        $this->postJson(self::URL, ['section' => 'story'])->assertUnauthorized();
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_who_may_change_nothing_takes_no_section(): void
    {
        Hook::register(SectionLibrary::CATEGORIES, 'about', 'About');
        Hook::register(SectionLibrary::REGISTRY, 'story', $this->section(files: ['picture:hero' => $this->file('hero.svg')]));
        $this->actingAs($this->editor(['billboards.view', 'billboards.delete']), 'admin');

        $this->postJson(self::URL, ['section' => 'story'])->assertForbidden();
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /**
     * @return array<string,array{string}>
     */
    public static function rightsToWrite(): array
    {
        return ['to create' => ['billboards.create'], 'to update' => ['billboards.update']];
    }

    #[DataProvider('rightsToWrite')]
    public function test_who_may_write_takes_a_section(string $permission): void
    {
        Hook::register(SectionLibrary::CATEGORIES, 'about', 'About');
        Hook::register(SectionLibrary::REGISTRY, 'story', $this->section());
        $this->actingAs($this->editor(['billboards.view', $permission]), 'admin');

        $this->postJson(self::URL, ['section' => 'story'])->assertOk();
    }

    // ---- what the editor shows ----

    public function test_the_field_shows_the_sections_and_the_categories_that_have_one_in_the_language_of_the_panel(): void
    {
        app('translator')->addLines(['sections.about' => 'About', 'sections.story' => 'Story', 'sections.story_about' => 'How it began.'], 'en', 'acme');
        app('translator')->addLines(['sections.about' => 'Über uns', 'sections.story' => 'Geschichte', 'sections.story_about' => 'Wie es begann.'], 'de', 'acme');
        Hook::register(SectionLibrary::CATEGORIES, 'about', 'acme::sections.about', 20);
        Hook::register(SectionLibrary::CATEGORIES, '7', 'Seven', 10);
        Hook::register(SectionLibrary::CATEGORIES, 'empty', 'Nothing in it', 30);
        Hook::register(SectionLibrary::REGISTRY, 'story', new SectionTemplate('about', 'acme::sections.story', $this->file('story.svg'), [], 'acme::sections.story_about'), 10);
        Hook::register(SectionLibrary::REGISTRY, '8', new SectionTemplate('7', 'Eight', $this->file('eight.png', 'png bytes'), []), 20);
        Hook::register(SectionLibrary::REGISTRY, 'broken', $this->section('empty', [['type' => 'unheard']]), 30);
        app()->setLocale('de');

        $this->assertSame([
            'categories' => [
                ['category' => '7', 'name' => 'Seven'],
                ['category' => 'about', 'name' => 'Über uns'],
            ],
            'sections' => [
                ['section' => 'story', 'category' => 'about', 'name' => 'Geschichte', 'description' => 'Wie es begann.', 'picture' => 'data:image/svg+xml;base64,'.base64_encode(self::SHAPES)],
                ['section' => '8', 'category' => '7', 'name' => 'Eight', 'description' => '', 'picture' => 'data:image/png;base64,'.base64_encode('png bytes')],
            ],
        ], LayoutField::make('layout')->toArray()['sectionLibrary']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_the_field_shows_an_empty_library_when_nothing_is_registered(): void
    {
        Hook::register(SectionLibrary::CATEGORIES, 'about', 'About');

        $this->assertSame(['categories' => [], 'sections' => []], LayoutField::make('layout')->toArray()['sectionLibrary']);
    }
}
