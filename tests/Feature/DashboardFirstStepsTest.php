<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Dashboard\Gadgets\FirstStepsGadget;
use Atrium\Admin\Dashboard\Steps\SearchEnginesStep;
use Atrium\Admin\Dashboard\Steps\SecondAdminStep;
use Atrium\Admin\Dashboard\Steps\SiteDomainStep;
use Atrium\Admin\Dashboard\Steps\SiteStatisticsStep;
use Atrium\Admin\Facades\Hook;
use Atrium\Admin\Models\AdminRole;
use Atrium\Admin\Models\AdminUser;
use Atrium\Admin\Support\Sites;
use Atrium\Admin\Tests\Fixtures\FirstSteps\BrokenStep;
use Atrium\Admin\Tests\Fixtures\FirstSteps\CountedStep;
use Atrium\Admin\Tests\Fixtures\FirstSteps\NowhereStep;
use Atrium\Admin\Tests\Fixtures\Post;
use Atrium\Admin\Tests\Fixtures\Tile;
use Atrium\Admin\Tests\TestCase;
use Illuminate\Support\Facades\Exceptions;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

/**
 * The dashboard's "First steps": what a new site still needs, the screen
 * where each step is done, and who sees which steps.
 */
final class DashboardFirstStepsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('atrium.resources', [Post::class]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        CountedStep::$built = 0;
        CountedStep::$done = false;
    }

    /** The panel's steps alone, without what a test registers after them. */
    private function onlySteps(string ...$keys): void
    {
        Hook::filter('atrium.ui.first-steps', static fn (array $steps): array => array_intersect_key($steps, array_flip($keys)), 100);
    }

    /**
     * @param  array<string,mixed>  $attributes
     */
    private function site(array $attributes): void
    {
        app(Sites::class)->current()->update($attributes);
    }

    private function editor(array $permissions, string $email = 'editor@example.com'): AdminUser
    {
        $editor = AdminUser::query()->create(['name' => 'Editor', 'email' => $email, 'password' => 'secret-password', 'is_active' => true]);
        $editor->roles()->attach(AdminRole::query()->create(['name' => "Editors of {$email}", 'permissions' => $permissions]));

        return $editor;
    }

    /**
     * @return array<string,array{key:string,done:bool}>
     */
    private function states(FirstStepsGadget $gadget): array
    {
        return array_column(array_map(static fn (array $step): array => ['key' => $step['key'], 'done' => $step['done']], $gadget->data()['steps']), 'done', 'key');
    }

    public function test_a_new_site_has_all_four_steps_to_do_with_their_screens(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $site = app(Sites::class)->current()->id;
        $gadget = new FirstStepsGadget;

        $this->assertTrue($gadget->isVisible());
        $this->assertSame('FirstStepsGadget', $gadget->component());
        $this->assertSame('First steps', $gadget->title());
        $this->assertSame('full', $gadget->width());
        $this->assertSame([
            'steps' => [
                ['key' => 'site-domain', 'label' => "Connect the site's own domain", 'where' => 'Sites', 'url' => route('admin.sites.edit', $site), 'done' => false],
                ['key' => 'site-statistics', 'label' => 'Connect visitor statistics', 'where' => 'Sites', 'url' => route('admin.sites.edit', $site), 'done' => false],
                ['key' => 'search-engines', 'label' => 'Confirm the site in search engines', 'where' => 'Sites', 'url' => route('admin.sites.edit', $site), 'done' => false],
                ['key' => 'second-admin', 'label' => 'Invite another administrator', 'where' => 'Administrators', 'url' => route('admin.users.create'), 'done' => false],
            ],
            'done' => 0,
            'site' => $site,
        ], $gadget->data());
    }

    public function test_the_title_may_be_given_and_the_tile_switched_off(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->assertSame('Start here', (new FirstStepsGadget(['title' => 'Start here']))->title());
        $this->assertFalse((new FirstStepsGadget(['enabled' => false]))->isVisible());
    }

    public function test_the_tile_counts_what_is_done_and_goes_away_once_all_is(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->site(['domains' => ['shop.by'], 'google_tag_id' => 'G-ABC123', 'google_verification' => 'token']);

        $gadget = new FirstStepsGadget;
        $this->assertTrue($gadget->isVisible());
        $this->assertSame(3, $gadget->data()['done']);
        $this->assertSame(['site-domain' => true, 'site-statistics' => true, 'search-engines' => true, 'second-admin' => false], $this->states($gadget));

        $this->editor([]);
        $this->assertFalse((new FirstStepsGadget)->isVisible());
    }

    /**
     * @return array<string,array{0:list<string>|null,1:bool}>
     */
    public static function domains(): array
    {
        return [
            'no domains' => [null, false],
            'localhost' => [['localhost'], false],
            'an IPv4 address' => [['127.0.0.1'], false],
            '.test' => [['shop.test'], false],
            '.local' => [['shop.local'], false],
            '.localhost' => [['shop.localhost'], false],
            '.example' => [['shop.example'], false],
            '.invalid' => [['shop.invalid'], false],
            'a real domain' => [['shop.by'], true],
            'a name that only ends like a test one' => [['latest.com'], true],
            'a real one among local ones' => [['localhost', 'shop.by'], true],
        ];
    }

    /**
     * @param  list<string>|null  $domains
     */
    #[DataProvider('domains')]
    public function test_the_domain_step_is_done_by_an_address_of_the_sites_own(?array $domains, bool $done): void
    {
        $this->site(['domains' => $domains]);

        $this->assertSame($done, app(SiteDomainStep::class)->isDone());
    }

    /**
     * @return array<string,array{0:array<string,string|null>,1:bool}>
     */
    public static function counters(): array
    {
        return [
            'none' => [[], false],
            'empty ones' => [['google_tag_id' => '', 'yandex_metrika_id' => ''], false],
            'Google' => [['google_tag_id' => 'G-ABC123'], true],
            'Yandex' => [['yandex_metrika_id' => '12345678'], true],
        ];
    }

    /**
     * @param  array<string,string|null>  $counters
     */
    #[DataProvider('counters')]
    public function test_the_statistics_step_is_done_by_any_counter(array $counters, bool $done): void
    {
        $this->site($counters);

        $this->assertSame($done, app(SiteStatisticsStep::class)->isDone());
    }

    /**
     * @return array<string,array{0:array<string,string|null>,1:bool}>
     */
    public static function verifications(): array
    {
        return [
            'none' => [[], false],
            'empty ones' => [['google_verification' => '', 'yandex_verification' => '', 'bing_verification' => ''], false],
            'Google' => [['google_verification' => 'token-g'], true],
            'Yandex' => [['yandex_verification' => 'token-y'], true],
            'Bing' => [['bing_verification' => 'token-b'], true],
        ];
    }

    /**
     * @param  array<string,string|null>  $verifications
     */
    #[DataProvider('verifications')]
    public function test_the_search_engines_step_is_done_by_any_verification(array $verifications, bool $done): void
    {
        $this->site($verifications);

        $this->assertSame($done, app(SearchEnginesStep::class)->isDone());
    }

    public function test_the_second_admin_step_is_done_once_someone_else_can_sign_in(): void
    {
        $this->admin();
        $this->assertFalse(app(SecondAdminStep::class)->isDone());

        $this->editor([]);
        $this->assertTrue(app(SecondAdminStep::class)->isDone());
    }

    public function test_an_administrator_sees_only_the_steps_their_roles_let_them_do(): void
    {
        $this->actingAs($this->editor(['users.create']), 'admin');
        $this->assertSame(['second-admin'], array_column((new FirstStepsGadget)->data()['steps'], 'key'));

        $this->actingAs($this->editor(['sites.view'], 'sites@example.com'), 'admin');
        $this->assertSame(['site-domain', 'site-statistics', 'search-engines'], array_column((new FirstStepsGadget)->data()['steps'], 'key'));
    }

    public function test_without_a_step_to_do_there_is_no_tile(): void
    {
        $this->actingAs($this->editor(['posts.view']), 'admin');
        $this->assertFalse((new FirstStepsGadget)->isVisible());

        // Nobody signed in can do anything either.
        $this->app['auth']->guard('admin')->logout();
        $this->assertFalse((new FirstStepsGadget)->isVisible());
    }

    public function test_a_step_on_a_screen_the_panel_lacks_is_left_out(): void
    {
        Exceptions::fake();
        $this->actingAs($this->admin(), 'admin');
        $this->onlySteps('acme.nowhere', 'acme.counted');
        Hook::register('atrium.ui.first-steps', 'acme.nowhere', NowhereStep::class);
        Hook::register('atrium.ui.first-steps', 'acme.counted', CountedStep::class);

        $this->assertSame([
            ['key' => 'acme.counted', 'label' => 'Counted', 'where' => 'Somewhere', 'url' => route('admin.posts.edit', 5), 'done' => false],
        ], (new FirstStepsGadget)->data()['steps']);
        // Left out quietly: a missing screen is not an error to report.
        Exceptions::assertNothingReported();
    }

    public function test_what_is_not_a_step_is_skipped_and_a_broken_one_is_reported(): void
    {
        Exceptions::fake();
        $this->actingAs($this->admin(), 'admin');
        $this->onlySteps('acme.model', 'acme.number', 'acme.object', 'acme.broken', 'acme.counted');
        Hook::register('atrium.ui.first-steps', 'acme.model', Post::class);
        Hook::register('atrium.ui.first-steps', 'acme.number', 42);
        Hook::register('atrium.ui.first-steps', 'acme.object', new Tile);
        Hook::register('atrium.ui.first-steps', 'acme.broken', BrokenStep::class);
        Hook::register('atrium.ui.first-steps', 'acme.counted', CountedStep::class);

        $this->assertSame(['acme.counted'], array_column((new FirstStepsGadget)->data()['steps'], 'key'));
        Exceptions::assertReported(fn (RuntimeException $e): bool => $e->getMessage() === 'The step is broken.');
        Exceptions::assertReportedCount(1);
    }

    public function test_a_number_for_a_key_still_comes_out_as_text(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->onlySteps('7');
        Hook::register('atrium.ui.first-steps', '7', CountedStep::class);

        $this->assertSame('7', (new FirstStepsGadget)->data()['steps'][0]['key']);
    }

    public function test_the_steps_are_worked_out_once_per_tile(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->onlySteps('acme.counted');
        Hook::register('atrium.ui.first-steps', 'acme.counted', CountedStep::class);

        $gadget = new FirstStepsGadget;
        $this->assertTrue($gadget->isVisible());
        CountedStep::$done = true;
        $this->assertSame(0, $gadget->data()['done']);
        $this->assertSame(1, CountedStep::$built);

        // A new tile sees the step done, and with all done there is no tile.
        $this->assertFalse((new FirstStepsGadget)->isVisible());
    }
}
