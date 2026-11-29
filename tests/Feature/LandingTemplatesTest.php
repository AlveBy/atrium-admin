<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Builder\BlockType;
use Atrium\Admin\Builder\BlockTypes;
use Atrium\Admin\Builder\LandingTemplate;
use Atrium\Admin\Builder\LandingTemplateCopy;
use Atrium\Admin\Builder\LandingTemplates;
use Atrium\Admin\Builder\Layout;
use Atrium\Admin\Builder\LayoutValidator;
use Atrium\Admin\Facades\Hook;
use Atrium\Admin\Fields\LayoutField;
use Atrium\Admin\Fields\TextField;
use Atrium\Admin\Models\AdminRole;
use Atrium\Admin\Models\AdminUser;
use Atrium\Admin\Models\Language;
use Atrium\Admin\Tests\Fixtures\Billboard;
use Atrium\Admin\Tests\Fixtures\Builder\NoteBlock;
use Atrium\Admin\Tests\TestCase;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

/**
 * The ready pages of the site builder: the registry, the copy a page gets of
 * one, the request the editor takes it with and what the field shows.
 */
final class LandingTemplatesTest extends TestCase
{
    private const URL = '/admin/site-builder/template';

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

        $this->directory = sys_get_temp_dir().'/atrium-landing-'.bin2hex(random_bytes(8));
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
     * One section of one column of the blocks given.
     *
     * @param  array<int,array{type:string,settings?:array<string,mixed>}>  $blocks
     * @param  array<string,string>  $files
     */
    private function template(array $blocks = [['type' => 'note', 'settings' => ['title' => 'Hello']]], array $files = [], string $name = 'Course', ?string $picture = null): LandingTemplate
    {
        return new LandingTemplate($name, $picture ?? $this->file('preview.svg'), [['columns' => [['blocks' => $blocks]]]], files: $files);
    }

    /**
     * @return array<string,mixed> the tree a page gets from the template
     */
    private function copy(LandingTemplate $template): array
    {
        return app(LandingTemplateCopy::class)->of($template);
    }

    /**
     * The settings of the first block of a copy of one note.
     *
     * @param  array<string,mixed>  $settings
     * @param  array<string,string>  $files
     * @return array<string,mixed>
     */
    private function copied(array $settings, array $files = []): array
    {
        return $this->copy($this->template([['type' => 'note', 'settings' => $settings]], $files))['sections'][0]['columns'][0]['blocks'][0]['settings'];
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

    private function languages(string ...$codes): void
    {
        Language::query()->delete();

        foreach ($codes as $sort => $code) {
            Language::query()->create(['code' => $code, 'name' => $code, 'active' => true, 'is_default' => $sort === 0, 'sort' => $sort]);
        }
    }

    /**
     * Lines of a translation namespace of the test's own.
     *
     * @param  array<string,string>  $lines
     */
    private function lines(string $locale, array $lines): void
    {
        app('translator')->addLines($lines, $locale, 'course');
    }

    /**
     * Keys in one order: what is compared is what the tree says.
     */
    private static function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        ksort($value);

        return array_map(self::sorted(...), $value);
    }

    // ---- the registry ----

    public function test_the_templates_that_work_are_offered_by_key_in_the_order_of_the_registry(): void
    {
        Hook::register(BlockTypes::REGISTRY, 'working', $this->type(true));
        Hook::register(BlockTypes::REGISTRY, 'switched-off', $this->type(false));
        $second = $this->template([['type' => 'note'], ['type' => 'working']]);
        $first = $this->template();
        $empty = new LandingTemplate('Nothing yet', $this->file('empty.svg'), []);

        Hook::register(LandingTemplates::REGISTRY, 'second', $second, 20);
        Hook::register(LandingTemplates::REGISTRY, 'first', $first, 10);
        Hook::register(LandingTemplates::REGISTRY, 'empty', $empty, 30);
        Hook::register(LandingTemplates::REGISTRY, 'no-such-block', $this->template([['type' => 'note'], ['type' => 'unheard']]), 40);
        Hook::register(LandingTemplates::REGISTRY, 'block-is-off', $this->template([['type' => 'switched-off'], ['type' => 'note']]), 50);
        Hook::register(LandingTemplates::REGISTRY, 'not-a-template', ['name' => 'Course'], 60);

        $templates = app(LandingTemplates::class);

        $this->assertSame(['first' => $first, 'second' => $second, 'empty' => $empty], $templates->all());
        $this->assertSame($second, $templates->get('second'));

        foreach (['no-such-block', 'block-is-off', 'not-a-template', 'unheard'] as $key) {
            $this->assertNull($templates->get($key), $key);
        }
    }

    public function test_a_template_lists_the_type_of_each_of_its_blocks(): void
    {
        $template = new LandingTemplate('Course', 'preview.svg', [
            ['columns' => [['blocks' => [['type' => 'text'], ['type' => 'button']]], ['blocks' => []], ['blocks' => [['type' => 'text']]]]],
            ['columns' => [['blocks' => [['type' => 'map']]]]],
        ]);

        $this->assertSame(['text', 'button', 'text', 'map'], $template->blockTypes());
        $this->assertSame([], (new LandingTemplate('Course', 'preview.svg', []))->blockTypes());
        $this->assertSame(['', []], [$template->description, $template->files]);
    }

    public function test_a_text_of_a_template_is_a_translation_line_or_itself(): void
    {
        $this->lines('en', ['page.name' => 'Course']);
        $this->lines('de', ['page.name' => 'Kurs']);

        $this->assertSame('Course', LandingTemplates::line('course::page.name'));
        $this->assertSame('Kurs', LandingTemplates::line('course::page.name', 'de'));
        app()->setLocale('de');
        $this->assertSame('Kurs', LandingTemplates::line('course::page.name'));
        $this->assertSame('A course. Online.', LandingTemplates::line('A course. Online.'));
        $this->assertSame('', LandingTemplates::line(''));
        // A key that names a whole group is not a text.
        $this->assertSame('course::page', LandingTemplates::line('course::page'));
    }

    // ---- the copy ----

    public function test_the_copy_has_ids_of_its_own_and_keeps_the_layout_of_every_width(): void
    {
        $screens = static fn (string $visibility): array => ['tablet' => ['visibility' => $visibility], 'phone' => ['order' => 2]];
        $template = new LandingTemplate('Course', $this->file('preview.svg'), [
            [
                'id' => 'mine',
                'settings' => ['width' => 'full', 'tone' => 'tinted'],
                'screens' => ['desktop' => ['padding' => 'large'], 'phone' => ['padding' => 'small']],
                'columns' => [
                    ['id' => 'mine', 'settings' => ['span' => 8], 'screens' => ['tablet' => ['span' => 6], 'phone' => ['span' => 12]], 'blocks' => [
                        ['id' => 'mine', 'type' => 'note', 'settings' => ['framed' => true], 'screens' => $screens('hidden')],
                        ['type' => 'note'],
                    ]],
                    ['settings' => ['span' => 4], 'blocks' => []],
                ],
            ],
            ['columns' => [['blocks' => [['type' => 'note', 'settings' => ['colour' => 'red']]]]]],
        ]);

        $tree = $this->copy($template);
        [$first, $second] = $tree['sections'];
        [$wide, $narrow] = $first['columns'];
        [$note, $bare] = $wide['blocks'];
        $other = $second['columns'][0];

        $ids = [$first['id'], $second['id'], $wide['id'], $narrow['id'], $other['id'], $note['id'], $bare['id'], $other['blocks'][0]['id']];

        foreach (['s', 's', 'c', 'c', 'c', 'b', 'b', 'b'] as $at => $prefix) {
            $this->assertMatchesRegularExpression('/^'.$prefix.'[A-Za-z0-9]{16}$/D', $ids[$at]);
        }

        $this->assertSame($ids, array_values(array_unique($ids)));
        $this->assertNotSame($ids[0], $this->copy($template)['sections'][0]['id']);
        $this->assertSame(self::sorted([
            'version' => Layout::VERSION,
            'sections' => [
                [
                    'id' => $ids[0],
                    'settings' => ['width' => 'full', 'tone' => 'tinted'],
                    'screens' => ['desktop' => ['padding' => 'large'], 'phone' => ['padding' => 'small']],
                    'columns' => [
                        ['id' => $ids[2], 'settings' => ['span' => 8], 'screens' => ['tablet' => ['span' => 6], 'phone' => ['span' => 12]], 'blocks' => [
                            ['id' => $ids[5], 'type' => 'note', 'settings' => ['framed' => true], 'screens' => $screens('hidden')],
                            ['id' => $ids[6], 'type' => 'note', 'settings' => []],
                        ]],
                        ['id' => $ids[3], 'settings' => ['span' => 4], 'blocks' => []],
                    ],
                ],
                ['id' => $ids[1], 'columns' => [['id' => $ids[4], 'blocks' => [['id' => $ids[7], 'type' => 'note', 'settings' => ['colour' => 'red']]]]]],
            ],
        ]), self::sorted($tree));
        $this->assertNull(app(LayoutValidator::class)->problem($tree, null, false));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_template_without_sections_is_an_empty_page(): void
    {
        $this->assertSame(['version' => Layout::VERSION, 'sections' => []], $this->copy(new LandingTemplate('Nothing', $this->file('preview.svg'), [])));
    }

    public function test_the_texts_are_written_in_every_content_language_that_has_them(): void
    {
        $this->languages('en', 'fr', 'de', 'pt-br');
        $this->lines('en', ['page.title' => 'Hello']);
        $this->lines('de', ['page.title' => 'Hallo']);
        $this->lines('pt_BR', ['page.title' => 'Olá']);
        // The panel's language does not decide what the page says.
        app()->setLocale('de');

        $this->assertSame(
            ['title' => ['en' => 'Hello', 'de' => 'Hallo', 'pt-br' => 'Olá']],
            $this->copied(['title' => 'course::page.title']),
        );
    }

    public function test_the_default_language_always_has_the_text(): void
    {
        $this->languages('fr', 'de');
        $this->lines('en', ['page.title' => 'Hello']);
        $this->lines('de', ['page.title' => 'Hallo']);
        app()->setLocale('de');

        // No French line: the fallback language's one stands in.
        $this->assertSame(['title' => ['fr' => 'Hello', 'de' => 'Hallo']], $this->copied(['title' => 'course::page.title']));
        $this->assertSame(['title' => ['fr' => 'Plain words']], $this->copied(['title' => 'Plain words']));
    }

    public function test_the_default_language_with_a_region_is_translated(): void
    {
        $this->languages('pt-br');
        $this->lines('en', ['page.title' => 'Hello']);
        $this->lines('pt_BR', ['page.title' => 'Olá']);

        $this->assertSame(['title' => ['pt-br' => 'Olá']], $this->copied(['title' => 'course::page.title']));
    }

    public function test_a_text_written_by_language_is_taken_as_it_is(): void
    {
        $this->lines('en', ['page.title' => 'Hello']);

        $this->assertSame(
            ['title' => ['de' => 'course::page.title']],
            $this->copied(['title' => ['de' => 'course::page.title']]),
        );
        $this->assertSame(['title' => null], $this->copied(['title' => null]));
    }

    public function test_a_setting_that_is_not_translated_keeps_what_it_has(): void
    {
        $this->lines('en', ['page.title' => 'Hello']);

        $this->assertSame(
            ['colour' => 'course::page.title', 'framed' => false],
            $this->copied(['colour' => 'course::page.title', 'framed' => false]),
        );
    }

    public function test_the_page_gets_copies_of_the_pictures_on_the_uploads_disk(): void
    {
        $files = [
            'picture:hero' => $this->file('hero.svg'),
            'picture:same' => $this->file('same.svg'),
            'picture:photo' => $this->file('photo.png', 'png bytes'),
        ];

        $settings = $this->copied([
            'title' => 'picture:hero',
            'colour' => 'picture:hero',
            'framed' => [['image' => 'picture:photo', 'alt' => 'unheard', 'width' => 5], 'picture:same', null],
        ], $files);

        $shapes = 'landing/'.hash('sha256', self::SHAPES).'.svg';
        $photo = 'landing/'.hash('sha256', 'png bytes').'.png';

        $this->assertSame([
            // A translatable setting is a text, whatever it says.
            'title' => ['en' => 'picture:hero'],
            'colour' => "/storage/{$shapes}",
            'framed' => [['image' => "/storage/{$photo}", 'alt' => 'unheard', 'width' => 5], "/storage/{$shapes}", null],
        ], $settings);
        $this->assertEqualsCanonicalizing([$shapes, $photo], Storage::disk('public')->allFiles());
        $this->assertSame(self::SHAPES, Storage::disk('public')->get($shapes));
        $this->assertSame('png bytes', Storage::disk('public')->get($photo));
    }

    public function test_the_pictures_go_to_the_disk_uploads_go_to(): void
    {
        config(['atrium.uploads.disk' => 'media']);
        Storage::fake('media');

        $settings = $this->copied(['colour' => 'picture:hero'], ['picture:hero' => $this->file('hero.svg')]);

        $path = 'landing/'.hash('sha256', self::SHAPES).'.svg';
        $this->assertSame([$path], Storage::disk('media')->allFiles());
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame(Storage::disk('media')->url($path), $settings['colour']);
    }

    public function test_a_picture_the_disk_does_not_take_stops_the_copy(): void
    {
        $file = $this->file('hero.svg');
        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('put')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('public')->andReturn($disk);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("The picture {$file} could not be copied to the disk public.");

        $this->copy($this->template(files: ['picture:hero' => $file]));
    }

    public function test_the_page_keeps_its_copy_when_the_template_changes(): void
    {
        $picture = $this->file('hero.svg');
        Hook::register(BlockTypes::REGISTRY, 'photo', $this->type(true));
        Hook::register(LandingTemplates::REGISTRY, 'course', $this->template(
            [['type' => 'note', 'settings' => ['title' => 'Before']], ['type' => 'photo', 'settings' => ['image' => 'picture:hero']]],
            ['picture:hero' => $picture],
        ));
        $this->actingAs($this->admin(), 'admin');
        $tree = $this->postJson(self::URL, ['template' => 'course'])->assertOk()->json('tree');
        $this->post('/admin/billboards', ['name' => 'Course', 'layout' => $tree])->assertSessionHasNoErrors()->assertRedirect();

        // The template says something else now, and its picture is another one.
        File::put($picture, 'another picture');
        Hook::register(LandingTemplates::REGISTRY, 'course', $this->template(
            [['type' => 'note', 'settings' => ['title' => 'After']], ['type' => 'photo', 'settings' => ['image' => 'picture:hero']]],
            ['picture:hero' => $picture],
        ));
        $next = $this->postJson(self::URL, ['template' => 'course'])->assertOk()->json('tree');

        $kept = Billboard::query()->sole()->layout;
        $path = 'landing/'.hash('sha256', self::SHAPES).'.svg';
        $this->assertSame(self::sorted($tree), self::sorted($kept));
        [$note, $photo] = $kept['sections'][0]['columns'][0]['blocks'];
        $this->assertSame(['title' => ['en' => 'Before']], $note['settings']);
        $this->assertSame(['image' => "/storage/{$path}"], $photo['settings']);
        $this->assertSame(self::SHAPES, Storage::disk('public')->get($path));
        $this->assertSame(['en' => 'After'], $next['sections'][0]['columns'][0]['blocks'][0]['settings']['title']);
        $this->assertSame('/storage/landing/'.hash('sha256', 'another picture').'.svg', $next['sections'][0]['columns'][0]['blocks'][1]['settings']['image']);
    }

    // ---- taking one ----

    public function test_the_editor_is_given_the_tree_of_the_template_it_chose(): void
    {
        Hook::register(LandingTemplates::REGISTRY, 'course', $this->template(), 10);
        Hook::register(LandingTemplates::REGISTRY, 'other', $this->template([['type' => 'note', 'settings' => ['title' => 'Other']]]), 20);
        $this->actingAs($this->admin(), 'admin');

        $response = $this->postJson(self::URL, ['template' => 'other'])->assertOk();

        $this->assertSame(['tree'], array_keys($response->json()));
        $this->assertSame(Layout::VERSION, $response->json('tree.version'));
        $this->assertCount(1, $response->json('tree.sections'));
        $this->assertSame(['en' => 'Other'], $response->json('tree.sections.0.columns.0.blocks.0.settings.title'));
        $this->assertSame(0, Billboard::query()->count());
    }

    /**
     * @return array<string,array{string}>
     */
    public static function templatesThatAreNotThere(): array
    {
        return ['never registered' => ['unheard'], 'of a block that is not registered' => ['broken']];
    }

    #[DataProvider('templatesThatAreNotThere')]
    public function test_a_template_that_is_not_offered_is_not_found(string $key): void
    {
        $files = ['picture:hero' => $this->file('hero.svg')];
        Hook::register(LandingTemplates::REGISTRY, 'course', $this->template(files: $files));
        Hook::register(LandingTemplates::REGISTRY, 'broken', $this->template([['type' => 'unheard']], $files));
        $this->actingAs($this->admin(), 'admin');

        $this->postJson(self::URL, ['template' => $key])
            ->assertNotFound()
            ->assertJsonPath('message', 'This template is not available any more. Reload the page.');
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /**
     * @return array<string,array{array<string,mixed>}>
     */
    public static function requestsThatNameNoTemplate(): array
    {
        return [
            'nothing' => [[]],
            'an empty name' => [['template' => '']],
            'a list' => [['template' => ['course']]],
            'a number' => [['template' => 5]],
        ];
    }

    /**
     * @param  array<string,mixed>  $data
     */
    #[DataProvider('requestsThatNameNoTemplate')]
    public function test_a_request_has_to_name_the_template(array $data): void
    {
        Hook::register(LandingTemplates::REGISTRY, 'course', $this->template());
        $this->actingAs($this->admin(), 'admin');

        $this->postJson(self::URL, $data)->assertUnprocessable()->assertJsonValidationErrors('template');
    }

    public function test_a_guest_takes_no_template(): void
    {
        Hook::register(LandingTemplates::REGISTRY, 'course', $this->template(files: ['picture:hero' => $this->file('hero.svg')]));

        $this->postJson(self::URL, ['template' => 'course'])->assertUnauthorized();
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_who_may_change_nothing_takes_no_template(): void
    {
        Hook::register(LandingTemplates::REGISTRY, 'course', $this->template(files: ['picture:hero' => $this->file('hero.svg')]));
        $this->actingAs($this->editor(['billboards.view', 'billboards.delete']), 'admin');

        $this->postJson(self::URL, ['template' => 'course'])->assertForbidden();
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
    public function test_who_may_write_takes_a_template(string $permission): void
    {
        Hook::register(LandingTemplates::REGISTRY, 'course', $this->template());
        $this->actingAs($this->editor(['billboards.view', $permission]), 'admin');

        $this->postJson(self::URL, ['template' => 'course'])->assertOk();
    }

    // ---- what the editor shows ----

    public function test_the_field_shows_the_templates_in_the_language_of_the_panel(): void
    {
        $this->lines('en', ['page.name' => 'Course', 'page.about' => 'For a course.']);
        $this->lines('de', ['page.name' => 'Kurs', 'page.about' => 'Für einen Kurs.']);
        Hook::register(LandingTemplates::REGISTRY, 'course', new LandingTemplate(
            'course::page.name', $this->file('course.svg'), [], 'course::page.about',
        ), 10);
        Hook::register(LandingTemplates::REGISTRY, '7', new LandingTemplate('Seven', $this->file('seven.png', 'png bytes'), []), 20);
        Hook::register(LandingTemplates::REGISTRY, 'odd', new LandingTemplate('Odd', $this->file('odd.unheard', 'bytes'), []), 30);
        Hook::register(LandingTemplates::REGISTRY, 'broken', $this->template([['type' => 'unheard']]), 40);
        app()->setLocale('de');

        $this->assertSame([
            ['template' => 'course', 'name' => 'Kurs', 'description' => 'Für einen Kurs.', 'picture' => 'data:image/svg+xml;base64,'.base64_encode(self::SHAPES)],
            ['template' => '7', 'name' => 'Seven', 'description' => '', 'picture' => 'data:image/png;base64,'.base64_encode('png bytes')],
            ['template' => 'odd', 'name' => 'Odd', 'description' => '', 'picture' => 'data:application/octet-stream;base64,'.base64_encode('bytes')],
        ], LayoutField::make('layout')->toArray()['landingTemplates']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_the_field_shows_no_template_when_none_is_registered(): void
    {
        $this->assertSame([], LayoutField::make('layout')->toArray()['landingTemplates']);
    }
}
