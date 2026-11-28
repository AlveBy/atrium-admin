<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Fields;

use Atrium\Admin\Facades\Hook;
use Atrium\Admin\Support\ContentLanguages;
use Atrium\Admin\Support\Sites;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * How a record's page will look in search results and as a shared link,
 * drawn in the browser from what is typed on the form: the name, the SEO
 * fields and the address.
 *
 *     SeoPreviewField::make('seo_preview')->model(Page::class)
 *         ->address('code', 'parent_id', fn (): array => [4 => 'about'])
 *
 * What the site puts around those texts — the title's template, the site's
 * name, the default picture — comes from the server, and a module that
 * changes them says so with the `atrium.seo.preview` filter. Nothing is
 * submitted.
 */
final class SeoPreviewField extends DisplayField
{
    /** A title longer than this is cut short in search results. */
    public const TITLE_LIMIT = 60;

    /** The same for a description. */
    public const DESCRIPTION_LIMIT = 160;

    protected bool $showOnCreate = true;

    /** @var class-string<Model>|null */
    private ?string $model = null;

    private ?string $descriptionField = null;

    private ?string $codeField = null;

    private ?string $parentField = null;

    /** @var (Closure():array<int,string>)|null */
    private ?Closure $parentPaths = null;

    public function getType(): string
    {
        return 'seoPreview';
    }

    /**
     * Whose pages are previewed: the title and description templates are
     * set per model.
     *
     * @param  class-string<Model>  $model
     */
    public function model(string $model): self
    {
        $this->model = $model;

        return $this;
    }

    /**
     * The form's field with the record's own text: its beginning stands in for
     * a description nobody has written.
     */
    public function text(string $field): self
    {
        $this->descriptionField = $field;

        return $this;
    }

    /**
     * Where the address comes from: the form's field with the last part of
     * it and, for a tree, the field with the parent and the paths of the
     * records that may be one. Without it the preview shows the site's own
     * address.
     *
     * @param  (Closure():array<int,string>)|null  $parentPaths
     */
    public function address(string $codeField, ?string $parentField = null, ?Closure $parentPaths = null): self
    {
        $this->codeField = $codeField;
        $this->parentField = $parentField;
        $this->parentPaths = $parentPaths;

        return $this;
    }

    protected function getFieldProps(): array
    {
        $site = app(Sites::class)->current();
        $key = 'atrium.seo.templates.'.$this->model;

        $preview = [
            'siteName' => (string) ($site->name ?: config('app.name')),
            'baseUrl' => $site->url(),
            'defaultLanguage' => app(ContentLanguages::class)->default(),
            'titlePattern' => (string) (config($key.'.title') ?? '{name}'),
            'descriptionPattern' => (string) (config($key.'.description') ?? ''),
            'titleSuffix' => (string) config('atrium.seo.title_suffix', ''),
            // The typed title and description show in the default language only.
            'ownTextsInDefaultLanguageOnly' => false,
            'image' => null,
            'titleLimit' => self::TITLE_LIMIT,
            'descriptionLimit' => self::DESCRIPTION_LIMIT,
            'descriptionField' => $this->descriptionField,
            'codeField' => $this->codeField,
            'parentField' => $this->parentField,
            // Always an object in the browser, an empty one too.
            'parentPaths' => (object) ($this->parentPaths === null ? [] : ($this->parentPaths)()),
        ];

        return ['preview' => Hook::apply('atrium.seo.preview', $preview, $this->model)];
    }
}
