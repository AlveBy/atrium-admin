<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Auth\Permissions;
use Atrium\Admin\Tests\Concerns\CreatesEditors;
use Atrium\Admin\Tests\TestCase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;

/**
 * What whoever a request acts for may do in a module: asked by the fields one
 * module adds to another module's form.
 */
final class CurrentMayTest extends TestCase
{
    use CreatesEditors;

    protected function defineDatabaseMigrations(): void
    {
        parent::defineDatabaseMigrations();

        $this->loadMigrationsFrom(dirname((string) (new ReflectionClass(Sanctum::class))->getFileName(), 2).'/database/migrations');
    }

    private function may(string $action): ?bool
    {
        return app(Permissions::class)->currentMay('menus', $action);
    }

    public function test_with_nobody_signed_in_there_is_no_answer(): void
    {
        $this->assertNull($this->may('view'));
        $this->assertNull($this->may('update'));
    }

    public function test_an_administrator_may_do_what_their_roles_say(): void
    {
        $this->actingAs($this->editor(['menus.view']), 'admin');

        $this->assertTrue($this->may('view'));
        $this->assertFalse($this->may('update'));
    }

    public function test_a_superadmin_may_do_anything(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->assertTrue($this->may('delete'));
    }

    /**
     * @return array<string,array{0:array<int,string>,1:array<int,string>,2:string,3:bool}>
     */
    public static function tokens(): array
    {
        return [
            'reading with a token to read' => [['menus.view'], ['menus:read'], 'view', true],
            'reading with a token to write only' => [['menus.view'], ['menus:write'], 'view', false],
            'changing with a token to write' => [['menus.update'], ['menus:write'], 'update', true],
            'changing with a token to read only' => [['menus.update'], ['menus:read'], 'update', false],
            'deleting counts as writing' => [['menus.delete'], ['menus:write'], 'delete', true],
            'a token for another module' => [['menus.view'], ['pages:read'], 'view', false],
            'a token that allows more than its owner may' => [['menus.view'], ['menus:write'], 'update', false],
        ];
    }

    /**
     * @param  array<int,string>  $permissions
     * @param  array<int,string>  $abilities
     */
    #[DataProvider('tokens')]
    public function test_a_token_narrows_what_its_owner_may_do(array $permissions, array $abilities, string $action, bool $allowed): void
    {
        $editor = $this->editor($permissions);
        $this->actingAs($editor->withAccessToken($editor->createToken('agent', $abilities)->accessToken), 'admin');

        $this->assertSame($allowed, $this->may($action));
    }
}
