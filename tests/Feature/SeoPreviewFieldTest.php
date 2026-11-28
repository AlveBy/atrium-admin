<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Tests\Feature;

use Atrium\Admin\Api\ApiDocumentation;
use Atrium\Admin\Facades\Hook;
use Atrium\Admin\Fields\SeoPreviewField;
use Atrium\Admin\Models\Site;
use Atrium\Admin\Tests\Fixtures\Dictionary;
use Atrium\Admin\Tests\Fixtures\Post;
use Atrium\Admin\Tests\TestCase;
use Inertia\Testing\AssertableInertia;

/**
 * The preview of a record's page in search results: what the form is told so
 * that the browser can draw it.
 */
final class SeoPreviewFieldTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.name', 'Demo site');
        $app['config']->set('atrium.resources', [Dictionary::class]);
    }

    public function test_a_preview_nobody_has_set_up_words_a_page_by_its_name(): void
    {
        Site::query()->where('is_default', true)->sole()->update(['name' => 'Fruit shop']);
        config()->set('atrium.seo.title_suffix', null);

        $field = SeoPreviewField::make('seo_preview')->toArray();

        $this->assertSame('seoPreview', $field['type']);
        $this->assertEquals([
            'siteName' => 'Fruit shop',
            'baseUrl' => url('/'),
            'defaultLanguage' => 'en',
            'titlePattern' => '{name}',
            'descriptionPattern' => '',
            'titleSuffix' => '',
            'ownTextsInDefaultLanguageOnly' => false,
            'image' => null,
            'titleLimit' => 60,
            'descriptionLimit' => 160,
            'descriptionField' => null,
            'codeField' => null,
            'parentField' => null,
            'parentPaths' => (object) [],
        ], $field['preview']);
        // An empty list of parents is still an object in the browser.
        $this->assertStringContainsString('"parentPaths":{}', (string) json_encode($field['preview']));
    }

    public function test_a_site_without_a_name_is_called_after_the_app(): void
    {
        Site::query()->where('is_default', true)->sole()->update(['name' => '']);

        $this->assertSame('Demo site', SeoPreviewField::make('seo_preview')->toArray()['preview']['siteName']);
    }

    public function test_settings_that_are_no_text_reach_the_page_as_text(): void
    {
        Site::query()->where('is_default', true)->sole()->update(['name' => '']);
        config()->set('app.name', null);
        config()->set('atrium.seo.templates.'.Post::class, ['title' => 5, 'description' => 7]);
        config()->set('atrium.seo.title_suffix', null);

        $preview = SeoPreviewField::make('seo_preview')->model(Post::class)->toArray()['preview'];

        $this->assertSame(['', '5', '7', ''], [$preview['siteName'], $preview['titlePattern'], $preview['descriptionPattern'], $preview['titleSuffix']]);
    }

    public function test_the_wording_of_a_model_and_the_suffix_come_from_the_config(): void
    {
        config()->set('atrium.seo.templates.'.Post::class, ['title' => '{name} for sale', 'description' => 'Buy {name}']);
        config()->set('atrium.seo.title_suffix', ' | Demo site');

        $preview = SeoPreviewField::make('seo_preview')->model(Post::class)->toArray()['preview'];

        $this->assertSame(['{name} for sale', 'Buy {name}', ' | Demo site'], [$preview['titlePattern'], $preview['descriptionPattern'], $preview['titleSuffix']]);
        // Another model keeps the plain wording.
        $this->assertSame('{name}', SeoPreviewField::make('seo_preview')->model(Dictionary::class)->toArray()['preview']['titlePattern']);
    }

    public function test_the_text_and_the_address_say_which_fields_of_the_form_to_read(): void
    {
        $preview = SeoPreviewField::make('seo_preview')
            ->text('body')
            ->address('code', 'parent_id', static fn (): array => [4 => 'about', 7 => 'about/team'])
            ->toArray()['preview'];

        $this->assertSame(['body', 'code', 'parent_id'], [$preview['descriptionField'], $preview['codeField'], $preview['parentField']]);
        $this->assertEquals((object) [4 => 'about', 7 => 'about/team'], $preview['parentPaths']);

        $flat = SeoPreviewField::make('seo_preview')->address('slug')->toArray()['preview'];
        $this->assertSame(['slug', null], [$flat['codeField'], $flat['parentField']]);
        $this->assertEquals((object) [], $flat['parentPaths']);
    }

    public function test_a_module_changes_the_preview_of_the_model_it_is_told(): void
    {
        Hook::filter('atrium.seo.preview', static fn (array $preview, ?string $model): array => [...$preview, 'titleSuffix' => ' of '.$model]);

        $this->assertSame(' of '.Post::class, SeoPreviewField::make('seo_preview')->model(Post::class)->toArray()['preview']['titleSuffix']);
        $this->assertSame(' of ', SeoPreviewField::make('seo_preview')->toArray()['preview']['titleSuffix']);
    }

    public function test_both_forms_show_the_preview_and_nothing_of_it_is_saved(): void
    {
        $this->actingAs($this->admin(), 'admin')->get('/admin/dictionaries/create')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('fields.4.type', 'seoPreview')
                ->where('fields.4.preview.codeField', 'name'));

        $this->post('/admin/dictionaries', ['name' => 'Fruit', 'sort' => 1, 'seo_preview' => 'typed over'])->assertSessionHasNoErrors();

        $record = Dictionary::query()->sole();
        $this->get("/admin/dictionaries/{$record->id}/edit")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('fields.3.type', 'seoPreview'));
    }

    public function test_the_api_documentation_leaves_the_preview_out(): void
    {
        $names = array_column(app(ApiDocumentation::class)->module('dictionaries')['fields'], 'name');

        $this->assertSame(['name', 'sort', 'keywords', 'first_words'], $names);
    }
}
