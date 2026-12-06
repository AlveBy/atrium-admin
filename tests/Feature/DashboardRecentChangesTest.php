<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Dashboard\Gadgets\RecentChangesGadget;
use Atrium\Admin\Models\Activity;
use Atrium\Admin\Models\AdminRole;
use Atrium\Admin\Models\AdminUser;
use Atrium\Admin\Models\Site;
use Atrium\Admin\Support\Sites;
use Atrium\Admin\Tests\Fixtures\Note;
use Atrium\Admin\Tests\Fixtures\Post;
use Atrium\Admin\Tests\TestCase;
use Illuminate\Support\Carbon;

/**
 * The dashboard's "Recently edited": the records last changed, each once,
 * with who changed them and a way back to their form.
 */
final class DashboardRecentChangesTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('atrium.resources', [Post::class, Note::class]);
    }

    /**
     * @param  array<string,mixed>  $attributes
     */
    private function entry(array $attributes): Activity
    {
        return Activity::query()->create([
            'module' => 'posts', 'record_id' => 1, 'record_title' => 'Apple', 'event' => 'updated', 'source' => 'admin', ...$attributes,
        ]);
    }

    private function editor(array $permissions): AdminUser
    {
        $editor = AdminUser::query()->create(['name' => 'Editor', 'email' => 'editor@example.com', 'password' => 'secret-password', 'is_active' => true]);
        $editor->roles()->attach(AdminRole::query()->create(['name' => 'Editors', 'permissions' => $permissions]));

        return $editor;
    }

    /**
     * @param  array<string,mixed>  $options
     * @return list<array<string,mixed>>
     */
    private function items(array $options = []): array
    {
        return (new RecentChangesGadget($options))->data()['items'];
    }

    public function test_each_record_is_shown_once_with_its_latest_change(): void
    {
        $admin = $this->admin();
        $post = Post::query()->create(['name' => 'Apple']);
        Carbon::setTestNow('2026-11-30 08:00:00');
        $oldest = $this->entry(['record_id' => $post->id + 200, 'record_title' => 'Plum', 'event' => 'restored']);
        Carbon::setTestNow('2026-12-01 09:00:00');
        $this->entry(['record_id' => $post->id, 'event' => 'created', 'admin_user_id' => $admin->id, 'admin_name' => 'Admin']);
        Carbon::setTestNow('2026-12-02 10:30:00');
        $latest = $this->entry(['record_id' => $post->id, 'record_title' => 'Green apple', 'admin_name' => 'Kate']);
        $gone = $this->entry(['record_id' => $post->id + 100, 'record_title' => 'Pear', 'event' => 'deleted', 'source' => 'api']);
        Carbon::setTestNow();

        $this->actingAs($admin, 'admin');

        $this->assertSame([
            ['id' => $gone->id, 'module' => 'Posts', 'title' => 'Pear', 'url' => null, 'event' => 'deleted', 'who' => null, 'mine' => false, 'at' => '2026-12-02T10:30:00+00:00'],
            ['id' => $latest->id, 'module' => 'Posts', 'title' => 'Green apple', 'url' => route('admin.posts.edit', $post->id), 'event' => 'updated', 'who' => 'Kate', 'mine' => false, 'at' => '2026-12-02T10:30:00+00:00'],
            // After the left-out duplicate the list still runs on without a gap.
            ['id' => $oldest->id, 'module' => 'Posts', 'title' => 'Plum', 'url' => null, 'event' => 'restored', 'who' => null, 'mine' => false, 'at' => '2026-11-30T08:00:00+00:00'],
        ], $this->items());
    }

    public function test_the_same_id_in_two_modules_is_two_records(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->entry(['module' => 'posts', 'record_id' => 3]);
        $this->entry(['module' => 'notes', 'record_id' => 3]);

        $this->assertSame(['Notes', 'Posts'], array_column($this->items(), 'module'));
    }

    public function test_what_you_changed_yourself_is_marked_as_yours(): void
    {
        $admin = $this->admin();
        $this->entry(['record_id' => 1, 'admin_user_id' => $admin->id, 'admin_name' => 'Admin']);
        $this->entry(['record_id' => 2, 'admin_user_id' => $admin->id + 1, 'admin_name' => 'Kate']);
        $this->entry(['record_id' => 3, 'admin_user_id' => null, 'admin_name' => null, 'source' => 'console']);

        $this->actingAs($admin, 'admin');
        // Newest first: the console's, Kate's, then the administrator's own.
        $this->assertSame([false, false, true], array_column($this->items(), 'mine'));
    }

    public function test_without_anyone_signed_in_nothing_is_marked_as_theirs(): void
    {
        $this->entry(['admin_user_id' => null, 'admin_name' => null]);

        $this->assertSame([false], array_column($this->items(), 'mine'));
    }

    public function test_six_records_by_default_and_between_one_and_twenty_when_asked(): void
    {
        $this->actingAs($this->admin(), 'admin');

        foreach (range(1, 22) as $id) {
            $this->entry(['record_id' => $id]);
        }

        $this->assertCount(6, $this->items());
        $this->assertSame([22, 21], array_map(static fn (array $item): int => (int) Activity::query()->findOrFail($item['id'])->record_id, $this->items(['count' => 2])));
        $this->assertCount(1, $this->items(['count' => 0]));
        $this->assertCount(20, $this->items(['count' => 50]));
    }

    public function test_only_the_last_fifty_entries_are_looked_through(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->entry(['record_id' => 2, 'record_title' => 'Older']);

        foreach (range(1, 49) as $ignored) {
            $this->entry(['record_id' => 1, 'record_title' => 'Busy']);
        }

        $this->assertSame(['Busy', 'Older'], array_column($this->items(), 'title'));

        $this->entry(['record_id' => 1, 'record_title' => 'Busy']);
        $this->assertSame(['Busy'], array_column($this->items(), 'title'));
    }

    public function test_entries_of_another_site_are_left_out(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $other = Site::query()->create(['code' => 'other', 'name' => 'Other', 'languages' => ['en'], 'default_language' => 'en']);
        $this->entry(['record_id' => 1, 'record_title' => 'Here', 'site_id' => app(Sites::class)->current()->id]);
        $this->entry(['record_id' => 2, 'record_title' => 'There', 'site_id' => $other->id]);
        $this->entry(['record_id' => 3, 'record_title' => 'Shared', 'site_id' => null]);

        $this->assertSame(['Shared', 'Here'], array_column($this->items(), 'title'));
    }

    public function test_an_editor_sees_the_modules_their_roles_open(): void
    {
        $this->entry(['module' => 'posts', 'record_title' => 'Post']);
        $this->entry(['module' => 'notes', 'record_title' => 'Note']);

        $this->actingAs($this->editor(['notes.view']), 'admin');

        $this->assertSame(['Note'], array_column($this->items(), 'title'));
        $this->assertTrue((new RecentChangesGadget)->isVisible());
    }

    public function test_an_editor_who_may_open_no_module_with_history_sees_no_tile(): void
    {
        $this->actingAs($this->editor([]), 'admin');

        $this->assertFalse((new RecentChangesGadget)->isVisible());
    }

    public function test_the_tile_is_away_when_the_log_is_switched_off_or_the_tile_is(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->assertTrue((new RecentChangesGadget)->isVisible());
        $this->assertFalse((new RecentChangesGadget(['enabled' => false]))->isVisible());

        config(['atrium.history.enabled' => false]);
        $this->assertFalse((new RecentChangesGadget)->isVisible());
    }

    public function test_the_whole_log_is_linked_for_those_who_may_open_it(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->assertSame(route('admin.activity.index'), (new RecentChangesGadget)->data()['allUrl']);

        config(['atrium.superadmin_routes' => ['admin.activity.']]);
        $this->actingAs($this->editor(['posts.view']), 'admin');
        $this->assertNull((new RecentChangesGadget)->data()['allUrl']);

        $this->app['auth']->guard('admin')->logout();
        $this->assertNull((new RecentChangesGadget)->data()['allUrl']);
    }

    public function test_it_is_a_half_tile_with_its_own_title_unless_told_otherwise(): void
    {
        $gadget = new RecentChangesGadget;
        $this->assertSame('RecentChangesGadget', $gadget->component());
        $this->assertSame('Recently edited', $gadget->title());
        $this->assertSame('half', $gadget->width());

        $this->assertSame('Latest', (new RecentChangesGadget(['title' => 'Latest']))->title());
        $this->assertSame('full', (new RecentChangesGadget(['width' => 'full']))->width());
        $this->assertSame('half', (new RecentChangesGadget(['width' => 'wide']))->width());
    }
}
