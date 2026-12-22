<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Builder\Layout;
use Atrium\Admin\Fields\FormBuilderField;
use Atrium\Admin\History\Revisions;
use Atrium\Admin\Http\Controllers\BuilderController;
use Atrium\Admin\Models\AdminRole;
use Atrium\Admin\Models\AdminUser;
use Atrium\Admin\Tests\Fixtures\Billboard;
use Atrium\Admin\Tests\Fixtures\Questionnaire;
use Atrium\Admin\Tests\TestCase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

/**
 * The editor's steps on the fields of a form: a list of fields and the texts
 * beside it, kept as a draft, drawn, checked and published like the blocks of
 * a page.
 */
final class FormEditorStepsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('atrium.resources', [Questionnaire::class, Billboard::class]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Questionnaire::reset();
        Billboard::reset();
        $this->actingAs($this->admin(), 'admin');
    }

    protected function tearDown(): void
    {
        Questionnaire::reset();
        Billboard::reset();

        parent::tearDown();
    }

    /**
     * @param  array<string,mixed>  $more
     * @return array<string,mixed>
     */
    private static function question(string $name, array $more = []): array
    {
        return ['name' => $name, 'type' => 'text', 'width' => 12, 'label' => ['en' => ucfirst($name)], ...$more];
    }

    /**
     * What the editor holds: the questions and the texts beside them.
     *
     * @param  array<int,array<string,mixed>>  $questions
     * @return array<string,mixed>
     */
    private static function value(array $questions, string $caption = 'Hello', string $thanks = 'Thanks'): array
    {
        return ['builder' => $questions, 'caption' => ['en' => $caption], 'thanks' => ['en' => $thanks]];
    }

    private function questionnaire(): Questionnaire
    {
        return Questionnaire::query()->create(['name' => 'Poll', 'builder' => [self::question('one')], 'caption' => ['en' => 'Was'], 'thanks' => ['en' => 'Old'], 'must_have' => 'one']);
    }

    private function url(Questionnaire $record, string $path = '', string $field = 'builder'): string
    {
        return "/admin/questionnaires/{$record->id}/builder/{$field}{$path}";
    }

    /** What the record holds, as the editor starts from it. */
    private function held(Questionnaire $record): array
    {
        $record = $record->fresh();

        return ['builder' => $record->builder, 'caption' => $record->getTranslations('caption'), 'thanks' => $record->getTranslations('thanks')];
    }

    /**
     * @param  array<string,mixed>  $more
     */
    private function send(string $method, Questionnaire $record, string $path, mixed $value, array $more = []): TestResponse
    {
        return $this->{$method}($this->url($record, $path), [
            'draft' => app(Revisions::class)->draft($record->fresh(), 'builder')?->id,
            'tree' => $value,
            'base' => Layout::fingerprint($this->held($record)),
            ...$more,
        ]);
    }

    public function test_the_draft_waits_and_the_record_stays_as_it_is(): void
    {
        $record = $this->questionnaire();
        $value = self::value([self::question('two')]);

        $this->send('putJson', $record, '/draft', $value)
            ->assertOk()
            ->assertJsonPath('draft.stale', false)
            ->assertJsonPath('draft.author', 'Admin');

        $this->assertSame('one', $record->fresh()->builder[0]['name']);
        $this->assertSame(['en' => 'Was'], $record->fresh()->getTranslations('caption'));
        $this->assertEquals(['builder' => $value], app(Revisions::class)->draft($record->fresh(), 'builder')?->values);

        // The editor that opened later gets what is saved: the draft, and the published form beside it.
        $this->postJson($this->url($record, '/preview'), ['tree' => $value, 'language' => 'en'])->assertOk();
    }

    public function test_publishing_saves_the_questions_and_the_texts_and_keeps_a_version(): void
    {
        $record = $this->questionnaire();
        $value = self::value([self::question('one'), self::question('two', ['key' => 'n2'])], 'Welcome', 'Thank you');
        $this->send('putJson', $record, '/draft', $value)->assertOk();

        $state = $this->send('postJson', $record, '/publish', $value)
            ->assertOk()
            ->assertJsonPath('draft', null)
            ->assertJsonPath('published.caption.en', 'Welcome')
            ->assertJsonPath('published.thanks.en', 'Thank you')
            ->assertJsonPath('published.builder.1.name', 'two');

        $record = $record->fresh();
        $this->assertSame(['one', 'two'], array_column($record->builder, 'name'));
        $this->assertArrayNotHasKey('key', $record->builder[1]);
        $this->assertSame('Welcome', $record->caption);
        $this->assertSame('Thank you', $record->thanks);
        $this->assertNull(app(Revisions::class)->draft($record, 'builder'));
        $this->assertTrue($state->json('versions.0.current'));

        // The version of that save is opened with the questions and the texts it held.
        $version = $state->json('versions.0.id');
        $this->getJson($this->url($record, "/versions/{$version}"))
            ->assertOk()
            ->assertJsonPath('tree.builder.1.name', 'two')
            ->assertJsonPath('tree.caption.en', 'Welcome');
    }

    public function test_a_version_without_the_questions_is_not_one_of_theirs_and_one_without_texts_has_empty_ones(): void
    {
        $record = $this->questionnaire();
        $this->send('postJson', $record, '/publish', self::value([self::question('one'), self::question('two')]))->assertOk();
        $revision = app(Revisions::class)->of($record->fresh())->firstOrFail();

        $revision->forceFill(['values' => ['name' => 'Poll']])->save();
        $this->getJson($this->url($record, "/versions/{$revision->id}"))->assertNotFound();

        $revision->forceFill(['values' => ['builder' => [self::question('old')]]])->save();
        $this->getJson($this->url($record, "/versions/{$revision->id}"))
            ->assertOk()
            ->assertJsonPath('tree.builder.0.name', 'old')
            ->assertJsonPath('tree.caption', [])
            ->assertJsonPath('tree.thanks', []);
    }

    public function test_a_record_without_the_texts_has_empty_ones(): void
    {
        $record = Questionnaire::query()->create(['name' => 'Bare', 'builder' => [self::question('one')]]);
        $this->send('putJson', $record, '/draft', self::value([self::question('two')]))->assertOk();

        $this->send('deleteJson', $record, '/draft', null)
            ->assertOk()
            ->assertJsonPath('published.caption', [])
            ->assertJsonPath('published.thanks', []);
    }

    public function test_discarding_goes_back_to_what_is_published(): void
    {
        $record = $this->questionnaire();
        $this->send('putJson', $record, '/draft', self::value([self::question('two')]))->assertOk();

        $this->send('deleteJson', $record, '/draft', null)
            ->assertOk()
            ->assertJsonPath('draft', null)
            ->assertJsonPath('tree.builder.0.name', 'one')
            ->assertJsonPath('tree.caption.en', 'Was');
    }

    public function test_a_draft_may_be_unfinished_but_a_wrong_one_is_refused(): void
    {
        $record = $this->questionnaire();

        // A question with no name and no label yet, in the draft but not in the form.
        $unfinished = self::value([['type' => 'text', 'width' => 4, 'key' => 'new-1']]);
        $this->send('putJson', $record, '/draft', $unfinished)->assertOk();
        $this->send('postJson', $record, '/publish', $unfinished)->assertStatus(422)->assertJsonPath('node', null);

        $this->send('putJson', $record, '/draft', ['builder' => 'x', 'caption' => [], 'thanks' => []])
            ->assertStatus(422)
            ->assertJsonPath('message', 'The Questions field must be an array.');

        foreach ([
            'a text that is none' => ['builder' => [], 'caption' => ['en' => ['x']], 'thanks' => []],
            'no text at all' => ['builder' => []],
            'a question off the grid' => self::value([self::question('a', ['width' => 13])]),
            'a type that is not offered' => self::value([self::question('a', ['type' => 'file'])]),
        ] as $value) {
            $this->send('putJson', $record, '/draft', $value)->assertStatus(422)->assertJsonPath('node', null);
        }

        $this->send('putJson', $record, '/draft', null)->assertStatus(422);
    }

    public function test_publishing_asks_what_the_modules_own_form_asks_including_the_columns_that_read_the_questions(): void
    {
        $record = $this->questionnaire();
        $gone = self::value([self::question('other')]);

        // The column that names a question "one" is checked against the questions as they would be saved.
        $this->send('postJson', $record, '/publish', $gone)
            ->assertStatus(422)
            ->assertJsonPath('message', 'The question one is gone.')
            ->assertJsonPath('node', null);
        $this->assertSame('one', $record->fresh()->builder[0]['name']);

        // Not checked by the draft, which may be unfinished, and not by the preview.
        $this->send('putJson', $record, '/draft', $gone)->assertOk();
        $this->postJson($this->url($record, '/preview'), ['tree' => $gone, 'language' => 'en'])->assertOk();

        $record->forceFill(['must_have' => null])->save();
        $this->send('postJson', $record, '/publish', $gone)->assertOk();
        $this->assertSame('other', $record->fresh()->builder[0]['name']);
    }

    public function test_the_record_changed_meanwhile_is_told_before_it_is_replaced(): void
    {
        $record = $this->questionnaire();
        $value = self::value([self::question('one')], 'Mine');
        $sent = ['draft' => null, 'tree' => $value, 'base' => Layout::fingerprint($this->held($record))];

        $record->forceFill(['caption' => ['en' => 'Theirs']])->save();

        $this->postJson($this->url($record, '/publish'), $sent)->assertStatus(409)->assertJsonPath('conflict', 'published');
        $this->postJson($this->url($record, '/publish'), [...$sent, 'force' => true])->assertOk();
        $this->assertSame('Mine', $record->fresh()->caption);
    }

    public function test_the_preview_draws_the_record_with_the_questions_and_texts_it_is_sent(): void
    {
        $record = $this->questionnaire();
        $value = self::value([self::question('city'), self::question('street')], 'Where?', 'Done');

        $html = $this->postJson($this->url($record, '/preview'), ['tree' => $value, 'language' => 'en'])->assertOk()->getContent();

        $this->assertStringContainsString('city,street|Where?|Done', $html);
        $this->assertStringContainsString("script-src 'none'", $html);
        $this->assertSame('one', $record->fresh()->builder[0]['name']);

        $this->postJson($this->url($record, '/preview'), ['tree' => self::value([self::question('a', ['width' => 99])]), 'language' => 'en'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tree');
        $this->postJson($this->url($record, '/preview'), ['tree' => null, 'language' => 'en'])->assertStatus(422);
    }

    public function test_the_places_of_the_record_are_what_the_module_says(): void
    {
        $record = $this->questionnaire();

        $this->getJson($this->url($record, '/usage'))->assertOk()->assertExactJson(['places' => []]);

        // The router takes the step from outside the controller.
        $this->assertSame(['places' => []], app(BuilderController::class)->usage($record->id, 'builder', 'questionnaires')->getData(true));

        Questionnaire::$places = static fn (Questionnaire $poll): array => [
            3 => ['title' => "On {$poll->name}", 'url' => 'http://localhost/admin/pages/1/edit', 'where' => 'A block'],
        ];

        $this->getJson($this->url($record, '/usage'))->assertOk()->assertExactJson(['places' => [['title' => 'On Poll', 'url' => 'http://localhost/admin/pages/1/edit', 'where' => 'A block']]]);
    }

    public function test_the_form_editor_opens_with_what_is_published_and_where_the_form_stands(): void
    {
        $record = $this->questionnaire();
        $url = fn (string $path): string => url($this->url($record, $path));

        $this->get($this->url($record))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/Builder/FormEditor', false)
            ->where('title', 'Poll')
            ->where('recordId', $record->id)
            ->where('field.name', 'builder')
            ->where('field.label', 'Questions')
            ->where('tree', $this->held($record))
            ->where('published', $this->held($record))
            ->where('draft', null)
            ->where('urls.usage', $url('/usage'))
            ->where('urls.publish', $url('/publish')));
    }

    private function editorsOffered(array $fields): void
    {
        $record = $this->questionnaire();
        // The number is the database's: MySQL and PostgreSQL count on past a rolled back test.
        $expected = [];

        foreach ($fields as $field) {
            $expected[$field] = route('admin.questionnaires.builder', ['id' => $record->id, 'field' => $field]);
        }

        $this->get("/admin/questionnaires/{$record->id}/edit")->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('editors', $expected)->where('builders', []));
    }

    public function test_the_edit_screen_links_to_the_form_editor_of_the_fields(): void
    {
        $this->editorsOffered(['builder']);
    }

    public function test_the_edit_screen_has_no_link_to_fields_the_form_does_not_let_change(): void
    {
        Questionnaire::$editable = false;

        $this->editorsOffered([]);
    }

    public function test_the_edit_screen_has_no_link_for_who_may_only_view(): void
    {
        $viewer = AdminUser::query()->create(['name' => 'Viewer', 'email' => 'viewer@example.com', 'password' => 'secret-password', 'is_active' => true]);
        $viewer->roles()->attach(AdminRole::query()->create(['name' => 'Viewers', 'permissions' => ['questionnaires.view']]));
        $this->actingAs($viewer->fresh(), 'admin');

        $this->editorsOffered([]);
    }

    public function test_each_form_field_that_may_be_changed_has_its_own_editor_link(): void
    {
        $fields = [
            ...Questionnaire::getAdministrationFields(),
            FormBuilderField::make('second'),
            FormBuilderField::make('locked')->readonly(),
        ];
        $editor = static fn (string $field): string => route('admin.questionnaires.builder', ['id' => 5, 'field' => $field]);

        $this->assertSame(['builder' => $editor('builder'), 'second' => $editor('second')], BuilderController::editorsFor('admin.questionnaires', 5, $fields));
    }

    public function test_a_module_without_the_editor_s_routes_gets_no_form_editor_links(): void
    {
        $fields = Questionnaire::getAdministrationFields();

        $this->assertSame([], BuilderController::editorsFor('admin.nothing', 5, $fields));
        $this->assertSame(['builder' => route('admin.questionnaires.builder', ['id' => 5, 'field' => 'builder'])], BuilderController::editorsFor('admin.questionnaires', 5, $fields));
    }

    public function test_the_blocks_of_a_page_have_no_places(): void
    {
        $page = Billboard::query()->create(['name' => 'Summer', 'active' => true, 'layout' => ['version' => 1, 'sections' => []]]);
        $record = $this->questionnaire();

        $this->getJson("/admin/billboards/{$page->id}/builder/layout/usage")->assertNotFound();
        $this->getJson($this->url($record, '/usage', 'name'))->assertNotFound();
        $this->get("/admin/billboards/{$page->id}/builder/layout")->assertInertia(fn (AssertableInertia $screen) => $screen->component('Admin/Builder/Editor', false)->where('urls.usage', null));
    }

    public function test_a_mark_the_list_of_fields_makes_is_not_written_with_the_field(): void
    {
        $record = $this->questionnaire();
        $value = self::value([self::question('one', ['_key' => 'f1x1', 'key' => 'k1'])]);

        $this->send('postJson', $record, '/publish', $value)->assertOk();

        // MySQL keeps the keys of a JSON column in its own order.
        $this->assertEquals([self::question('one')], $record->fresh()->builder);
    }

    public function test_a_list_of_questions_the_form_does_not_let_change_is_not_edited(): void
    {
        $record = $this->questionnaire();
        Questionnaire::$editable = false;

        $this->send('putJson', $record, '/draft', self::value([self::question('two')]))->assertNotFound();
        $this->getJson($this->url($record, '/usage'))->assertNotFound();
    }
}
