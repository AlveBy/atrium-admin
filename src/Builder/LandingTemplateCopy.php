<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Builder;

use Atrium\Admin\Support\ContentLanguages;
use Atrium\Admin\Support\MediaUrl;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The tree a page gets from a template, or the sections it gets from the
 * section library: ids of its own, the texts in the site's content languages
 * and its own copies of the pictures, on the uploads disk. Nothing of it
 * points back to where it came from, so a template or a section that changes
 * later changes no page.
 *
 * @phpstan-import-type Block from LandingTemplate
 * @phpstan-import-type Section from LandingTemplate
 */
final class LandingTemplateCopy
{
    /** The folder of the uploads disk the pictures are copied to. */
    public const DIRECTORY = 'landing';

    public function __construct(
        private readonly BlockTypes $types,
        private readonly ContentLanguages $languages,
    ) {}

    /**
     * @param  LandingTemplate  $template  one of LandingTemplates, so its blocks work
     * @return array{version:int,sections:array<int,array<string,mixed>>}
     */
    public function of(LandingTemplate $template): array
    {
        return ['version' => Layout::VERSION, 'sections' => $this->sections($template->sections, $template->files)];
    }

    /**
     * The copy of sections, to put into a page: those of a template, or a
     * section of the library.
     *
     * @param  array<int,Section>  $sections  every block of a type that works now
     * @param  array<string,string>  $files  name => file of a picture they name
     * @return array<int,array<string,mixed>>
     */
    public function sections(array $sections, array $files): array
    {
        $files = array_map($this->store(...), $files);
        $types = $this->types->all();
        $copies = [];

        foreach ($sections as $section) {
            $columns = [];

            foreach ($section['columns'] as $column) {
                $blocks = [];

                foreach ($column['blocks'] as $block) {
                    $blocks[] = $this->block($block, $types[$block['type']]->translatable(), $files);
                }

                $columns[] = [...$column, 'id' => $this->id('c'), 'blocks' => $blocks];
            }

            $copies[] = [...$section, 'id' => $this->id('s'), 'columns' => $columns];
        }

        return $copies;
    }

    /**
     * @param  Block  $block
     * @param  array<int,string>  $translatable
     * @param  array<string,string>  $files  name => address of the copy
     * @return array<string,mixed>
     */
    private function block(array $block, array $translatable, array $files): array
    {
        $settings = [];

        foreach ($block['settings'] ?? [] as $name => $value) {
            $settings[$name] = in_array($name, $translatable, true) ? $this->words($value) : $this->pictures($value, $files);
        }

        return [...$block, 'id' => $this->id('b'), 'settings' => $settings];
    }

    /**
     * A translatable setting: the default language always, the others when
     * they have the line, so that a missing one shows the default.
     */
    private function words(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $default = $this->languages->default();
        $words = [$default => LandingTemplates::line($value, $this->locale($default))];

        foreach ($this->languages->codes() as $code) {
            if (Lang::hasForLocale($value, $this->locale($code))) {
                $words[$code] = LandingTemplates::line($value, $this->locale($code));
            }
        }

        return $words;
    }

    /**
     * Content languages are written "pt-br", translations "pt_BR".
     */
    private function locale(string $code): string
    {
        $parts = explode('-', $code);

        return isset($parts[1]) ? $parts[0].'_'.strtoupper($parts[1]) : $parts[0];
    }

    /**
     * @param  array<string,string>  $files
     */
    private function pictures(mixed $value, array $files): mixed
    {
        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => $this->pictures($item, $files), $value);
        }

        return is_string($value) ? $files[$value] ?? $value : $value;
    }

    /**
     * Copies a picture under a name made of its content: copying it again
     * adds nothing, and a changed picture does not replace the old one.
     */
    private function store(string $file): string
    {
        $disk = config()->string('atrium.uploads.disk', 'public');
        $contents = File::get($file);
        $path = self::DIRECTORY.'/'.hash('sha256', $contents).'.'.File::extension($file);

        if (! Storage::disk($disk)->put($path, $contents)) {
            throw new RuntimeException("The picture {$file} could not be copied to the disk {$disk}.");
        }

        return MediaUrl::forStored($disk, $path);
    }

    private function id(string $prefix): string
    {
        return $prefix.Str::random(16);
    }
}
