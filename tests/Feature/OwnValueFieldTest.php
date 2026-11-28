<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Api\ApiDocumentation;
use Atrium\Admin\History\Revisions;
use Atrium\Admin\Models\Activity;
use Atrium\Admin\Tests\Fixtures\Dictionary;
use Atrium\Admin\Tests\TestCase;
use Atrium\Admin\Transfer\Targets;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;

/**
 * A field whose value lives in rows of its own (KeepsOwnValue) is saved, shown,
 * logged and restored like any field of the form.
 */
final class OwnValueFieldTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('atrium.resources', [Dictionary::class]);
    }

    protected function defineDatabaseMigrations(): void
    {
        parent::defineDatabaseMigrations();

        $this->loadMigrationsFrom(dirname((string) (new ReflectionClass(Sanctum::class))->getFileName(), 2).'/database/migrations');
    }

    /**
     * @param  array<int,string>  $words
     */
    private function dictionary(array $words = ['pear', 'apple']): Dictionary
    {
        $record = Dictionary::query()->create(['name' => 'Fruit', 'sort' => 1]);

        foreach ($words as $word) {
            DB::table('post_keywords')->insert(['post_id' => $record->id, 'word' => $word]);
        }

        return $record;
    }

    /**
     * @return array<int,string>
     */
    private function words(Dictionary $record): array
    {
        return DB::table('post_keywords')->where('post_id', $record->id)->orderBy('word')->pluck('word')->all();
    }

    public function test_the_rows_of_a_new_record_are_written_once_it_is_saved(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post('/admin/dictionaries', ['name' => 'Fruit', 'sort' => 1, 'keywords' => ['pear', 'apple']])
            ->assertSessionHasNoErrors();

        $this->assertSame(['apple', 'pear'], $this->words(Dictionary::query()->sole()));
    }

    public function test_a_refusal_from_a_later_field_takes_the_whole_save_back(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post('/admin/dictionaries', ['name' => 'Fruit', 'sort' => 1, 'keywords' => ['pear'], 'first_words' => ['forbidden']])
            ->assertSessionHasErrors('first_words');

        $this->assertSame(0, Dictionary::query()->count());
        $this->assertSame(0, DB::table('post_keywords')->count());
    }

    public function test_the_form_shows_the_rows_and_asks_to_send_them_only_when_changed(): void
    {
        $record = $this->dictionary();

        $this->actingAs($this->admin(), 'admin')->get("/admin/dictionaries/{$record->id}/edit")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('item.keywords', ['apple', 'pear'])
                // A field of the form for new records only is not read.
                ->missing('item.first_words')
                ->where('fields.2.sendOnlyChanges', true)
                ->missing('fields.0.sendOnlyChanges'));
    }

    /**
     * @return array<string,array{0:array<string,mixed>,1:array<int,string>}>
     */
    public static function updates(): array
    {
        return [
            'another list' => [['keywords' => ['fig']], ['fig']],
            'an empty list' => [['keywords' => []], []],
            'an empty list as a multipart form writes it' => [['keywords' => ''], []],
            'nothing sent' => [[], ['apple', 'pear']],
            'a field the edit form does not have' => [['first_words' => ['fig']], ['apple', 'pear']],
        ];
    }

    /**
     * @param  array<string,mixed>  $sent
     * @param  array<int,string>  $expected
     */
    #[DataProvider('updates')]
    public function test_an_update_writes_the_rows_it_sends_and_leaves_the_rest(array $sent, array $expected): void
    {
        $record = $this->dictionary();

        $this->actingAs($this->admin(), 'admin')
            ->put("/admin/dictionaries/{$record->id}", ['name' => 'Fruits', 'sort' => 1, ...$sent])
            ->assertSessionHasNoErrors();

        $this->assertSame('Fruits', $record->refresh()->name);
        $this->assertSame($expected, $this->words($record));
    }

    /**
     * @return array<string,array{0:mixed}>
     */
    public static function refusedValues(): array
    {
        return [
            'not a list' => ['fig'],
            'longer than the rules allow' => [['a', 'b', 'c', 'd']],
            'refused while it is written' => [['fig', 'forbidden']],
        ];
    }

    #[DataProvider('refusedValues')]
    public function test_a_refused_value_leaves_the_record_and_its_rows_as_they_were(mixed $value): void
    {
        $record = $this->dictionary();

        $this->actingAs($this->admin(), 'admin')
            ->put("/admin/dictionaries/{$record->id}", ['name' => 'Fruits', 'sort' => 2, 'keywords' => $value])
            ->assertSessionHasErrors('keywords');

        $this->assertSame(['Fruit', 1], [$record->refresh()->name, $record->sort]);
        $this->assertSame(['apple', 'pear'], $this->words($record));
        $this->assertSame(0, Activity::query()->count());
    }

    public function test_the_log_tells_how_the_rows_changed_and_stays_silent_when_they_did_not(): void
    {
        $record = $this->dictionary();
        $this->actingAs($this->admin(), 'admin');

        $this->put("/admin/dictionaries/{$record->id}", ['name' => 'Fruit', 'sort' => 1, 'keywords' => ['pear', 'apple']])->assertSessionHasNoErrors();
        $this->assertSame(0, Activity::query()->count());

        $this->put("/admin/dictionaries/{$record->id}", ['name' => 'Fruit', 'sort' => 1, 'keywords' => ['fig']])->assertSessionHasNoErrors();
        $this->assertEquals(['keywords' => ['old' => ['apple', 'pear'], 'new' => ['fig']]], Activity::query()->sole()->changes);
    }

    public function test_putting_back_a_version_puts_back_the_rows(): void
    {
        $record = $this->dictionary();
        $this->actingAs($this->admin(), 'admin')
            ->put("/admin/dictionaries/{$record->id}", ['name' => 'Fruit', 'sort' => 1, 'keywords' => ['fig']])
            ->assertSessionHasNoErrors();
        $before = app(Revisions::class)->of($record)->get()->last();

        $this->post(route('admin.dictionaries.revert', ['id' => $record->id, 'revision' => $before->id]))->assertSessionHasNoErrors();

        $this->assertSame(['apple', 'pear'], $this->words($record));
    }

    public function test_the_api_shows_the_rows_and_writes_them(): void
    {
        $record = $this->dictionary();
        $token = $this->admin()->createToken('agent', ['dictionaries:read', 'dictionaries:write'])->plainTextToken;

        $this->withToken($token)->getJson("/api/v1/dictionaries/{$record->id}")->assertOk()->assertJsonPath('data.keywords', ['apple', 'pear']);

        // A change of something else leaves the rows alone.
        $this->withToken($token)->patchJson("/api/v1/dictionaries/{$record->id}", ['name' => 'Fruits'])->assertOk()->assertJsonPath('data.keywords', ['apple', 'pear']);
        $this->withToken($token)->patchJson("/api/v1/dictionaries/{$record->id}", ['keywords' => ['fig']])->assertOk()->assertJsonPath('data.keywords', ['fig']);
        $this->withToken($token)->patchJson("/api/v1/dictionaries/{$record->id}", ['keywords' => null])->assertOk()->assertJsonPath('data.keywords', []);

        $this->assertSame([], $this->words($record));
    }

    public function test_the_api_documentation_describes_the_value_as_the_field_does(): void
    {
        $fields = array_column(app(ApiDocumentation::class)->module('dictionaries')['fields'], null, 'name');

        $this->assertSame(['type' => 'array', 'items' => ['type' => 'string']], $fields['keywords']['schema']);
        $this->assertSame('The record\'s words.', $fields['keywords']['note']);
    }

    public function test_an_import_cannot_fill_the_rows(): void
    {
        $this->assertSame(['id', 'name', 'sort'], array_column(Targets::for(Dictionary::class)->options(), 'key'));
    }
}
