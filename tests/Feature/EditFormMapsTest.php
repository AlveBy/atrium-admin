<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Models\AdminRole;
use Atrium\Admin\Models\AdminUser;
use Atrium\Admin\Tests\Fixtures\Billboard;
use Atrium\Admin\Tests\Fixtures\Post;
use Atrium\Admin\Tests\Fixtures\Questionnaire;
use Atrium\Admin\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * What the edit form is told by field name: the page editor and the form
 * editor of each field. The browser looks a field up in them, so they are
 * objects even with nothing in them: an empty list has `sort`, `filter` and
 * `values` of its own, and a field of such a name was taken for one with an
 * editor and left out of the save.
 */
final class EditFormMapsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('atrium.resources', [Billboard::class, Post::class, Questionnaire::class]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Billboard::reset();
        Questionnaire::reset();
    }

    protected function tearDown(): void
    {
        Billboard::reset();
        Questionnaire::reset();

        parent::tearDown();
    }

    /**
     * @return array<string,array{0:class-string<Model>,1:string,2:array<int,string>,3:?string,4:?string}> model, module, rights, the field of builders, the field of editors
     */
    public static function forms(): array
    {
        return [
            'a page editor, may change' => [Billboard::class, 'billboards', ['view', 'update'], 'layout', null],
            'a page editor, may only view' => [Billboard::class, 'billboards', ['view'], null, null],
            'no editor, may change' => [Post::class, 'posts', ['view', 'update'], null, null],
            'no editor, may only view' => [Post::class, 'posts', ['view'], null, null],
            'a form editor, may change' => [Questionnaire::class, 'questionnaires', ['view', 'update'], null, 'builder'],
            'a form editor, may only view' => [Questionnaire::class, 'questionnaires', ['view'], null, null],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<int,string>  $rights
     */
    #[DataProvider('forms')]
    public function test_the_editors_of_the_fields_arrive_as_objects(string $model, string $module, array $rights, ?string $builder, ?string $editor): void
    {
        $record = $model::query()->create(['name' => 'Summer']);
        $user = AdminUser::query()->create(['name' => 'Editor', 'email' => 'editor@example.com', 'password' => 'secret-password', 'is_active' => true]);
        $user->roles()->attach(AdminRole::query()->create([
            'name' => 'Editors',
            'permissions' => array_map(static fn (string $right): string => "{$module}.{$right}", $rights),
        ]));

        $props = $this->actingAs($user->fresh(), 'admin')
            ->get("/admin/{$module}/{$record->getKey()}/edit")
            ->assertOk()
            ->viewData('page')['props'];

        // Encoded as the browser gets it: assertInertia() reads {} and [] alike.
        $expected = static fn (?string $field): string => json_encode((object) ($field === null ? [] : [
            $field => route("admin.{$module}.builder", ['id' => $record->getKey(), 'field' => $field]),
        ]));

        $this->assertSame($expected($builder), json_encode($props['builders']));
        $this->assertSame($expected($editor), json_encode($props['editors']));
    }
}
