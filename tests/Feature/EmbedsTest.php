<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Embeds\Embed;
use Atrium\Admin\Embeds\Embeds;
use Atrium\Admin\Facades\Hook;
use Atrium\Admin\Models\AdminRole;
use Atrium\Admin\Models\AdminUser;
use Atrium\Admin\Tests\Fixtures\Post;
use Atrium\Admin\Tests\Fixtures\PostEmbed;
use Atrium\Admin\Tests\Fixtures\ViewEmbed;
use Atrium\Admin\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Illuminate\View\ViewException;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

/**
 * Embeds: a module registers a type, the editor leaves a placeholder in the
 * HTML, and the site shows what the type renders in its place.
 */
final class EmbedsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Hook::register(Embeds::REGISTRY, 'post', new PostEmbed);
    }

    private function embeds(): Embeds
    {
        return $this->app->make(Embeds::class);
    }

    private function makePost(string $name, bool $active = true): Post
    {
        return Post::query()->create(['name' => $name, 'active' => $active]);
    }

    private function placeholder(string $type, int|string|null $id): string
    {
        return '<div data-atrium-embed="'.$type.'"'.($id === null ? '' : ' data-id="'.$id.'"').'></div>';
    }

    /**
     * @param  array<int,string>  $permissions
     */
    private function editor(array $permissions): AdminUser
    {
        $user = AdminUser::query()->create(['name' => 'Editor', 'email' => 'editor'.AdminUser::query()->count().'@example.com', 'password' => 'secret-password', 'is_active' => true]);
        $user->roles()->attach(AdminRole::query()->create(['name' => 'Role '.AdminRole::query()->count(), 'permissions' => $permissions]));

        return $user->fresh();
    }

    public function test_a_placeholder_is_swapped_for_the_embed_and_the_text_around_it_stays(): void
    {
        $post = $this->makePost('Hello');

        $html = '<p>Before</p>'.$this->placeholder('post', $post->id).'<p>After</p>';

        $this->assertSame('<p>Before</p><b>Hello</b><p>After</p>', $this->embeds()->render($html));
    }

    public function test_several_placeholders_are_swapped_each_with_its_own_item(): void
    {
        $one = $this->makePost('One');
        $two = $this->makePost('Two');

        $html = $this->placeholder('post', $two->id).'<hr>'.$this->placeholder('post', $one->id);

        $this->assertSame('<b>Two</b><hr><b>One</b>', $this->embeds()->render($html));
    }

    public function test_a_text_without_placeholders_comes_back_as_it_is(): void
    {
        $html = '<p>Plain <div data-other="post" data-id="1"></div></p>';

        $this->assertSame($html, $this->embeds()->render($html));
        $this->assertSame('', $this->embeds()->render(null));
        $this->assertSame('', $this->embeds()->render(''));
    }

    public function test_stripping_takes_the_placeholders_out_and_draws_nothing(): void
    {
        $post = $this->makePost('Hello');
        $html = '<p>Before</p>'.$this->placeholder('post', $post->id).'<DIV data-id="9" data-atrium-embed="gone"> </DIV><p>After</p>';

        $this->assertSame('<p>Before</p><p>After</p>', $this->embeds()->strip($html));
        $this->assertSame('<p>Before</p><p>After</p>', $this->embeds()->strip(new HtmlString($html)));
    }

    public function test_stripping_leaves_a_text_without_placeholders_as_it_is(): void
    {
        $html = '<p>Plain <div data-other="post" data-id="1"></div></p>';

        $this->assertSame($html, $this->embeds()->strip($html));
        $this->assertSame('', $this->embeds()->strip(null));
        $this->assertSame('', $this->embeds()->strip(''));
    }

    public function test_html_that_is_htmlable_is_taken_too(): void
    {
        $post = $this->makePost('Hello');

        $this->assertSame('<b>Hello</b>', $this->embeds()->render(new HtmlString($this->placeholder('post', $post->id))));
    }

    /**
     * @return array<string,array{string}>
     */
    public static function spellings(): array
    {
        return [
            'single quotes' => ["<div data-atrium-embed='post' data-id='%d'></div>"],
            'the other order' => ['<div data-id="%d" data-atrium-embed="post"></div>'],
            'more attributes' => ['<div class="x" data-atrium-embed="post" style="a:b" data-id="%d" contenteditable="false"></div>'],
            'spaces inside' => ['<div data-atrium-embed = "post" data-id = "%d" > </div>'],
            'capitals' => ['<DIV DATA-ATRIUM-EMBED="post" DATA-ID="%d"></DIV>'],
            'a line break inside' => ["<div data-atrium-embed=\"post\" data-id=\"%d\">\n</div>"],
            'entities in the value' => ['<div data-atrium-embed="po&#115;t" data-id="%d"></div>'],
        ];
    }

    #[DataProvider('spellings')]
    public function test_a_hand_written_placeholder_works_too(string $spelling): void
    {
        $post = $this->makePost('Hello');

        $this->assertSame('<b>Hello</b>', $this->embeds()->render(sprintf($spelling, $post->id)));
    }

    /**
     * @return array<string,array{string}>
     */
    public static function nothing(): array
    {
        return [
            'an unknown type' => ['<div data-atrium-embed="nope" data-id="1"></div>'],
            'a missing item' => ['<div data-atrium-embed="post" data-id="9999"></div>'],
            'an id that is not a number' => ['<div data-atrium-embed="post" data-id="abc"></div>'],
            'an id with a tail' => ['<div data-atrium-embed="post" data-id="1 or 1=1"></div>'],
            'no id' => ['<div data-atrium-embed="post"></div>'],
            'an unquoted type' => ['<div data-atrium-embed=post data-id="1"></div>'],
        ];
    }

    #[DataProvider('nothing')]
    public function test_what_cannot_be_shown_leaves_nothing_and_no_error(string $placeholder): void
    {
        $this->makePost('Hello');

        $this->assertSame('<p>a</p><p>b</p>', $this->embeds()->render('<p>a</p>'.$placeholder.'<p>b</p>'));
    }

    public function test_a_div_with_content_is_not_a_placeholder(): void
    {
        $post = $this->makePost('Hello');
        $html = '<div data-atrium-embed="post" data-id="'.$post->id.'">typed by hand</div>';

        $this->assertSame($html, $this->embeds()->render($html));
    }

    public function test_an_embed_that_fails_is_reported_and_the_page_goes_on(): void
    {
        Exceptions::fake();
        Hook::register(Embeds::REGISTRY, 'broken', new class implements Embed
        {
            public function label(): string
            {
                return 'Broken';
            }

            public function available(): bool
            {
                return true;
            }

            public function permitted(?AdminUser $user): bool
            {
                return true;
            }

            public function options(string $search): array
            {
                return [];
            }

            public function labels(array $ids): array
            {
                return [];
            }

            public function render(string $id): string
            {
                throw new RuntimeException('it failed');
            }
        });

        $this->assertSame('<p>a</p>', $this->embeds()->render('<p>a</p>'.$this->placeholder('broken', 1)));

        Exceptions::assertReported(fn (RuntimeException $error): bool => $error->getMessage() === 'it failed');
    }

    /**
     * @return array<string,array{string,string,int}>
     */
    public static function failingViews(): array
    {
        return [
            'a view that fails' => ['broken', '', 1],
            'a failure the embed catches itself' => ['fallback', '<aside>FALLBACK</aside>', 0],
        ];
    }

    #[DataProvider('failingViews')]
    public function test_an_embed_whose_view_fails_leaves_the_page_around_it_whole(string $id, string $shown, int $reported): void
    {
        Exceptions::fake();
        Hook::register(Embeds::REGISTRY, 'view', new ViewEmbed);
        $this->app['view']->addNamespace('acme', dirname(__DIR__).'/Fixtures/views');
        $texts = [$this->placeholder('view', 1), $this->placeholder('view', $id), $this->placeholder('view', 2)];
        Route::get('embedded', fn () => view('acme::embeds.page', ['texts' => $texts]));

        $content = (string) $this->get('embedded')->assertOk()->getContent();

        // The title and both pushes, the open component and loop, and the
        // style marked @once: each as if nothing had failed.
        $this->assertSame(
            '<title>Aboutus</title><main><divclass="box">'
            .'<li>1:<style>.view{}</style><aside>VIEW1</aside></li>'
            .'<li>2:'.$shown.'</li>'
            .'<li>3:<aside>VIEW2</aside>last</li>'
            .'</div></main><script>before</script><script>after</script><footer></footer>',
            preg_replace('/\s+/', '', $content),
        );
        Exceptions::assertReportedCount($reported);
    }

    public function test_a_text_drawn_outside_a_view_prints_once_what_its_embeds_mark_so(): void
    {
        Exceptions::fake();
        Hook::register(Embeds::REGISTRY, 'view', new ViewEmbed);
        $broken = $this->placeholder('view', 'broken');

        $html = $this->embeds()->render($broken.$this->placeholder('view', 1).$broken.$this->placeholder('view', 2));

        $this->assertSame('<style>.view {}</style><aside>VIEW 1</aside><aside>VIEW 2</aside>', $html);
        $this->assertTrue(view()->doneRendering());
        Exceptions::assertReported(fn (ViewException $error): bool => str_contains($error->getMessage(), 'broken view'));
        // The next text starts afresh.
        $this->assertSame('<style>.view {}</style><aside>VIEW 3</aside>', $this->embeds()->render($this->placeholder('view', 3)));
    }

    public function test_a_text_without_placeholders_leaves_the_views_as_they_are(): void
    {
        View::startSection('title', 'Kept');

        $this->embeds()->render('<p>Plain text</p>');

        $this->assertSame('Kept', View::yieldContent('title'));
    }

    public function test_an_error_that_gets_out_leaves_no_render_open(): void
    {
        Hook::register(Embeds::REGISTRY, 'lost', new class extends PostEmbed
        {
            public function available(): bool
            {
                throw new RuntimeException('no database');
            }
        });

        try {
            $this->embeds()->render($this->placeholder('lost', 1));
            $this->fail('The error was swallowed.');
        } catch (RuntimeException $error) {
            $this->assertSame('no database', $error->getMessage());
        }

        $this->assertTrue(view()->doneRendering());
    }

    public function test_a_type_whose_module_is_off_and_a_stranger_in_the_registry_are_not_used(): void
    {
        Hook::register(Embeds::REGISTRY, 'off', new class extends PostEmbed
        {
            public function available(): bool
            {
                return false;
            }
        });
        Hook::register(Embeds::REGISTRY, 'stranger', 'not an embed');
        $post = $this->makePost('Hello');

        $this->assertSame(['post'], array_keys($this->embeds()->all()));
        $this->assertNull($this->embeds()->get('off'));
        $this->assertSame('', $this->embeds()->render($this->placeholder('off', $post->id)));
        $this->assertInstanceOf(PostEmbed::class, $this->embeds()->get('post'));
    }

    public function test_the_blade_directive_swaps_the_placeholders(): void
    {
        $post = $this->makePost('Hello');

        $this->assertSame(
            '<p>x</p><b>Hello</b>',
            Blade::render('@embeds($html)', ['html' => new HtmlString('<p>x</p>'.$this->placeholder('post', $post->id))]),
        );
        $this->assertSame('<i>&lt;</i>', Blade::render('@embeds("<i>&lt;</i>")'));
    }

    public function test_the_picker_lists_the_types_an_administrator_may_use(): void
    {
        $this->assertSame([['type' => 'post', 'label' => 'Post', 'url' => '/admin/embeds/post']], $this->embeds()->types($this->admin()));
        $this->assertSame([], $this->embeds()->types($this->editor([])));
        $this->assertSame([['type' => 'post', 'label' => 'Post', 'url' => '/admin/embeds/post']], $this->embeds()->types($this->editor(['posts.view'])));
        $this->assertSame([['type' => 'post', 'label' => 'Post', 'url' => '/admin/embeds/post']], $this->embeds()->types(null));
    }

    public function test_every_admin_page_carries_the_types_for_the_insert_button(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->get('/admin')->assertInertia(fn (AssertableInertia $page) => $page->where('embeds', [['type' => 'post', 'label' => 'Post', 'url' => '/admin/embeds/post']]));
    }

    public function test_the_picker_endpoint_wants_a_signed_in_administrator(): void
    {
        $this->getJson('/admin/embeds/post')->assertUnauthorized();
    }

    public function test_the_picker_endpoint_knows_only_the_registered_types(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->getJson('/admin/embeds/nope')->assertNotFound();
    }

    public function test_the_picker_endpoint_is_closed_to_one_who_may_not_see_the_module(): void
    {
        $this->makePost('Hello');
        $this->actingAs($this->editor([]), 'admin');

        $this->getJson('/admin/embeds/post')->assertForbidden();
    }

    public function test_the_picker_endpoint_finds_items_by_a_few_words(): void
    {
        $hello = $this->makePost('Hello world');
        $this->makePost('Goodbye');
        $this->actingAs($this->editor(['posts.view']), 'admin');

        $this->getJson('/admin/embeds/post?q=hello')->assertOk()->assertExactJson(['data' => [['id' => (string) $hello->id, 'label' => 'Hello world']]]);
        $this->getJson('/admin/embeds/post?q=zzz')->assertOk()->assertExactJson(['data' => []]);
        $this->getJson('/admin/embeds/post')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/admin/embeds/post?q[]=x')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_the_picker_offers_twenty_items_at_most(): void
    {
        foreach (range(1, 25) as $number) {
            $this->makePost('Post '.$number);
        }
        $this->actingAs($this->admin(), 'admin');

        $this->getJson('/admin/embeds/post')->assertOk()->assertJsonCount(20, 'data');
    }

    public function test_the_names_of_known_ids_come_for_the_chips(): void
    {
        $one = $this->makePost('One');
        $two = $this->makePost('Two');
        $this->makePost('Three');
        $this->actingAs($this->admin(), 'admin');

        $this->getJson("/admin/embeds/post?ids={$two->id},{$one->id},zzz,9999")
            ->assertOk()
            ->assertExactJson(['data' => [['id' => (string) $one->id, 'label' => 'One'], ['id' => (string) $two->id, 'label' => 'Two']]]);
    }

    public function test_every_type_is_listed_with_its_key_as_text_even_a_numeric_one(): void
    {
        Hook::register(Embeds::REGISTRY, '7', new class extends PostEmbed
        {
            public function label(): string
            {
                return 'Seven';
            }
        });

        $this->assertSame(
            [
                ['type' => 'post', 'label' => 'Post', 'url' => '/admin/embeds/post'],
                ['type' => '7', 'label' => 'Seven', 'url' => '/admin/embeds/7'],
            ],
            $this->embeds()->types($this->admin()),
        );
    }

    public function test_a_type_nobody_registered_is_dropped_without_a_report(): void
    {
        Exceptions::fake();
        $post = $this->makePost('Hello');

        $this->assertSame('<p>a</p>', $this->embeds()->render('<p>a</p>'.$this->placeholder('nothing', $post->id)));
        Exceptions::assertNothingReported();
    }

    public function test_only_whole_numbers_are_ids(): void
    {
        $one = $this->makePost('One');
        $this->actingAs($this->admin(), 'admin');

        // A database would read "1.0" and "1e0" as 1.
        $this->getJson("/admin/embeds/post?ids={$one->id}.0,{$one->id}e0")->assertOk()->assertExactJson(['data' => []]);
        $this->assertSame([], $this->embeds()->get('post')?->labels(["{$one->id}.0"]));
        $this->assertSame('', $this->embeds()->get('post')?->render("{$one->id}.0"));
    }

    public function test_text_the_regex_engine_gives_up_on_is_left_as_it_was(): void
    {
        $html = '<p>a</p>'.$this->placeholder('post', $this->makePost('Hello')->id);

        $jit = ini_set('pcre.jit', '0');
        $limit = ini_set('pcre.backtrack_limit', '1');

        try {
            $this->assertSame($html, $this->embeds()->render($html));
            $this->assertSame($html, $this->embeds()->strip($html));
        } finally {
            ini_set('pcre.jit', (string) $jit);
            ini_set('pcre.backtrack_limit', (string) $limit);
        }
    }
}
