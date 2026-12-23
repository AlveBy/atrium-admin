<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Fields;

use Atrium\Admin\Builder\BlockTypes;
use Atrium\Admin\Builder\LandingTemplates;
use Atrium\Admin\Builder\Layout;
use Atrium\Admin\Builder\LayoutValidator;
use Atrium\Admin\Builder\SectionLibrary;
use Closure;
use Illuminate\Support\Facades\File;
use Symfony\Component\Mime\MimeTypes;

/**
 * A page built of blocks: sections, their columns and the blocks in them
 * (Atrium\Admin\Builder\Layout). The column holds the tree as JSON; cast it
 * to `array` on the model.
 *
 *     LayoutField::make('layout')->label('Blocks')
 *
 * The blocks on offer are those of the registry, with the fields they are set
 * up with; an empty page is offered the landing templates to start from, and
 * every page the ready sections of the section library.
 */
class LayoutField extends Field
{
    public function getType(): string
    {
        return 'layout';
    }

    protected function getFieldProps(): array
    {
        $types = [];

        foreach (app(BlockTypes::class)->all() as $key => $type) {
            $variants = [];

            foreach ($type->variants() as $value => $fields) {
                $variants[$value] = $this->settingsOf($fields(), $type->translatable());
            }

            $types[] = [
                'type' => (string) $key,
                'label' => $type->label(),
                'fields' => $this->settingsOf($type->fields(), $type->translatable()),
                'opens' => (object) $type->opens(),
                'variantBy' => $type->variantBy(),
                // An object in JSON whatever the values are.
                'variants' => (object) $variants,
            ];
        }

        $screenFields = [];

        foreach (Layout::SCREENS as $screen) {
            $screenFields[$screen] = [
                'section' => $this->settingsOf(Layout::screenFields('section', $screen)),
                'column' => $this->settingsOf(Layout::screenFields('column', $screen)),
                'block' => $this->settingsOf(Layout::screenFields('block', $screen)),
            ];
        }

        return [
            'types' => $types,
            'blockFields' => $this->settingsOf(app(BlockTypes::class)->fields()),
            'sectionFields' => $this->settingsOf(Layout::sectionFields()),
            'columnFields' => $this->settingsOf(Layout::columnFields()),
            'screenFields' => $screenFields,
            'maxSections' => Layout::MAX_SECTIONS,
            'maxColumns' => Layout::MAX_COLUMNS,
            'maxBlocks' => Layout::MAX_BLOCKS,
            'version' => Layout::VERSION,
            'landingTemplates' => $this->landingTemplates(),
            'sectionLibrary' => $this->sectionLibrary(),
        ];
    }

    /**
     * The edit form leaves the tree to the page editor and does not send it:
     * a tree that is not sent stays as it is, required or not.
     */
    public function getValidationRules(?FieldContext $context = null): array
    {
        $rules = [...$this->baseValidationRules($context), 'array', $this->treeRule($context)];

        return $context?->isEdit() && ! $context->present ? ['sometimes', ...$rules] : $rules;
    }

    /** Whether the form lets the tree change. */
    public function isEditable(): bool
    {
        return ! $this->disabled && ! $this->readonly;
    }

    private function treeRule(?FieldContext $context): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($context): void {
            if (! is_array($value)) {
                return;
            }

            $problem = app(LayoutValidator::class)->problem($value, $context?->record?->getAttribute($this->getColumn()), record: $context?->record);

            if ($problem !== null) {
                $fail($problem);
            }
        };
    }

    /**
     * What the editor shows to choose from, in the panel's language; the
     * tree of one is asked for when it is chosen.
     *
     * @return array<int,array{template:string,name:string,description:string,picture:string}>
     */
    private function landingTemplates(): array
    {
        $templates = [];

        foreach (app(LandingTemplates::class)->all() as $key => $template) {
            $templates[] = [
                'template' => (string) $key,
                'name' => LandingTemplates::line($template->name),
                'description' => LandingTemplates::line($template->description),
                'picture' => $this->picture($template->picture),
            ];
        }

        return $templates;
    }

    /**
     * The sections of the library that are on offer, and the categories that
     * have one, in the panel's language; the copy of one is asked for when it
     * is chosen.
     *
     * @return array{categories:array<int,array{category:string,name:string}>,sections:array<int,array{section:string,category:string,name:string,description:string,picture:string}>}
     */
    private function sectionLibrary(): array
    {
        $library = app(SectionLibrary::class);
        $sections = [];

        foreach ($library->all() as $key => $section) {
            $sections[] = [
                'section' => (string) $key,
                'category' => $section->category,
                'name' => LandingTemplates::line($section->name),
                'description' => LandingTemplates::line($section->description),
                'picture' => $this->picture($section->picture),
            ];
        }

        $used = array_column($sections, 'category');
        $categories = [];

        foreach ($library->categories() as $key => $name) {
            if (in_array((string) $key, $used, true)) {
                $categories[] = ['category' => (string) $key, 'name' => LandingTemplates::line($name)];
            }
        }

        return ['categories' => $categories, 'sections' => $sections];
    }

    /**
     * A picture of a card, inside the page: the file may lie anywhere, and
     * nothing publishes it.
     */
    private function picture(string $file): string
    {
        $type = MimeTypes::getDefault()->getMimeTypes(File::extension($file))[0] ?? 'application/octet-stream';

        return "data:{$type};base64,".base64_encode(File::get($file));
    }

    /**
     * @param  array<int,Field>  $fields
     * @param  array<int,string>  $translatable
     * @return array<int,array<string,mixed>>
     */
    private function settingsOf(array $fields, array $translatable = []): array
    {
        return array_map(static fn (Field $field): array => in_array($field->getName(), $translatable, true)
            ? [...$field->toArray(), 'translatable' => true]
            : $field->toArray(), $fields);
    }
}
