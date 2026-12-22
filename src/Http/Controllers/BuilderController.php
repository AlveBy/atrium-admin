<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Http\Controllers;

use Atrium\Admin\Api\ApiResources;
use Atrium\Admin\Builder\Subjects\FormSubject;
use Atrium\Admin\Builder\Subjects\LayoutSubject;
use Atrium\Admin\Builder\Subjects\Subject;
use Atrium\Admin\Contracts\Administrable;
use Atrium\Admin\Contracts\Previewable;
use Atrium\Admin\Fields\Field;
use Atrium\Admin\Fields\FormBuilderField;
use Atrium\Admin\Fields\LayoutField;
use Atrium\Admin\History\ActivityLog;
use Atrium\Admin\History\Revisions;
use Atrium\Admin\Models\AdminUser;
use Atrium\Admin\Models\Revision;
use Atrium\Admin\Support\ContentLanguages;
use Atrium\Admin\Transfer\RecordWriter;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The editor of a record's layout field, the page editor, and of a form's
 * fields: the screen it is built on, its preview, its draft and publishing
 * (docs/site-builder.md). Its routes check "update" of the module. What is
 * edited is a Subject: the tree of a layout, the fields of a form.
 *
 * Publishing saves the one field through the module's form, so it is
 * validated, logged and kept as a version like any save. A draft is not on
 * the record: it waits beside the versions (Revisions::draft()).
 *
 * Two people may have the same page open. A step names the draft the editor
 * has seen and, when it publishes, the published tree it started from; if
 * either changed meanwhile, the step is refused (409) until it is repeated
 * with `force`.
 */
final class BuilderController extends Controller
{
    public function __construct(
        private readonly ApiResources $resources,
        private readonly Revisions $revisions,
        private readonly ContentLanguages $languages,
    ) {}

    /**
     * Where the page editor of each layout field of a record is, for its edit
     * form; none for a module without the editor's routes.
     *
     * @param  array<int,Field>  $fields  those of the form
     * @return array<string,string> field name => address
     */
    public static function urlsFor(string $routeName, int $id, array $fields): array
    {
        if (! Route::has("{$routeName}.builder")) {
            return [];
        }

        $urls = [];

        foreach ($fields as $field) {
            if (self::opens($field)) {
                $urls[$field->getName()] = route("{$routeName}.builder", ['id' => $id, 'field' => $field->getName()]);
            }
        }

        return $urls;
    }

    /**
     * Where the form editor of each form field of a record is, for its edit
     * form; the form's own fields stay there too, as the second view of them.
     *
     * @param  array<int,Field>  $fields  those of the form
     * @return array<string,string> field name => address
     */
    public static function editorsFor(string $routeName, int $id, array $fields): array
    {
        if (! Route::has("{$routeName}.builder")) {
            return [];
        }

        $urls = [];

        foreach ($fields as $field) {
            if ($field instanceof FormBuilderField && $field->isEditable()) {
                $urls[$field->getName()] = route("{$routeName}.builder", ['id' => $id, 'field' => $field->getName()]);
            }
        }

        return $urls;
    }

    public function show(int $id, string $field, string $module): Response
    {
        [$record, $subject] = $this->target($module, $id, $field);

        $published = $subject->published($record);
        $draft = $this->revisions->draft($record, $field);
        $url = static fn (string $step): string => route("admin.{$module}.builder.{$step}", ['id' => $id, 'field' => $field]);

        return Inertia::render($subject instanceof LayoutSubject ? 'Admin/Builder/Editor' : 'Admin/Builder/FormEditor', [
            'title' => ActivityLog::titleOf($record),
            'adminLabel' => $this->resources->label($module),
            'routeName' => "admin.{$module}",
            'recordId' => $id,
            'field' => $subject->field()->toArray(),
            // What the editor opens with: the draft, when there is one.
            'tree' => $draft === null ? $published : $draft->values[$field],
            'published' => $published,
            'base' => $draft->base ?? $subject->fingerprint($published),
            'draft' => $draft === null ? null : $this->described($draft, $subject, $published),
            'versions' => $this->versions($record, $subject, $module),
            // A record that is switched off: publishing does not put it on the site.
            'hidden' => array_key_exists('active', $record->getAttributes()) && ! $record->getAttribute('active'),
            'urls' => [
                'edit' => route("admin.{$module}.edit", $id),
                'preview' => $record instanceof Previewable ? $url('preview') : null,
                'draft' => $url('draft'),
                'discard' => $url('discard'),
                'publish' => $url('publish'),
                // Where else the form stands on the site, for a form.
                'usage' => $subject instanceof FormSubject ? $url('usage') : null,
            ],
        ]);
    }

    /**
     * The record's page as the site would draw it with this tree. Nothing is
     * saved.
     */
    public function preview(Request $request, int $id, string $field, string $module): HttpResponse
    {
        [$record, $subject] = $this->target($module, $id, $field);

        abort_unless($record instanceof Previewable, 404);

        $data = $request->validate([
            'tree' => ['present', 'nullable', 'array'],
            'language' => ['required', Rule::in($this->languages->codes())],
        ]);

        $subject->apply($record, $data['tree']);

        $locale = app()->getLocale();
        app()->setLocale($data['language']);

        try {
            $html = $record->adminPreview($data['language'])->render();
        } finally {
            app()->setLocale($locale);
        }

        return response($this->framed($html));
    }

    /**
     * Saves the tree as the draft. Its blocks may be unfinished; only
     * publishing asks for them to be filled in.
     */
    public function draft(Request $request, int $id, string $field, string $module): JsonResponse
    {
        $data = $this->step($request, tree: true);

        return $this->locked($module, $id, $field, function (Model&Administrable $record, Subject $subject) use ($request, $data, $field): JsonResponse {
            $published = $subject->published($record);
            $draft = $this->revisions->draft($record, $field);

            if (! $request->boolean('force') && $draft?->id !== $this->seen($data)) {
                return $this->conflict('draft', $draft, $subject, $published);
            }

            $refusal = $this->refusal($subject, $data['tree'], $record, $published, complete: false);

            if ($refusal !== null) {
                return $refusal;
            }

            $kept = $this->revisions->keepDraft($record, $field, $data['tree'], $data['base'], $this->adminName());

            return response()->json(['draft' => $this->described($kept, $subject, $published)]);
        });
    }

    /**
     * Throws the draft away: the editor goes back to what is published.
     */
    public function discard(Request $request, int $id, string $field, string $module): JsonResponse
    {
        $data = $this->step($request, tree: false);

        return $this->locked($module, $id, $field, function (Model&Administrable $record, Subject $subject) use ($request, $data, $field, $module): JsonResponse {
            $draft = $this->revisions->draft($record, $field);

            if (! $request->boolean('force') && $draft?->id !== $this->seen($data)) {
                return $this->conflict('draft', $draft, $subject, $subject->published($record));
            }

            $this->revisions->dropDraft($record, $field);

            return $this->publishedState($record, $subject, $module);
        });
    }

    /**
     * Puts the tree on the record: saved as the module's form saves it
     * (validation, hooks, log, a version). The draft is done with.
     *
     * @throws ValidationException when the form does not take the record so
     */
    public function publish(Request $request, int $id, string $field, string $module): JsonResponse
    {
        $data = $this->step($request, tree: true);

        return $this->locked($module, $id, $field, function (Model&Administrable $record, Subject $subject) use ($request, $data, $field, $module): JsonResponse {
            $published = $subject->published($record);
            $draft = $this->revisions->draft($record, $field);

            if (! $request->boolean('force')) {
                if ($draft?->id !== $this->seen($data)) {
                    return $this->conflict('draft', $draft, $subject, $published);
                }

                if ($data['base'] !== $subject->fingerprint($published)) {
                    return $this->conflict('published', $draft, $subject, $published);
                }
            }

            // The form checks the value too; asked first, to say which node is wrong.
            $refusal = $this->refusal($subject, $data['tree'], $record, $published, complete: true);

            if ($refusal !== null) {
                return $refusal;
            }

            // The form saves a copy of the record and hands that back.
            $saved = (new RecordWriter($record::class))->write($subject->written($data['tree']), $record);
            $this->revisions->dropDraft($record, $field);

            return $this->publishedState($saved, $subject, $module);
        });
    }

    /**
     * The tree of an earlier version, for the editor to open.
     */
    public function version(int $id, string $field, int $revision, string $module): JsonResponse
    {
        [$record, $subject] = $this->target($module, $id, $field);

        abort_unless($this->revisions->enabledFor($record::class), 404);

        $values = $this->revisions->of($record)->findOrFail($revision)->values;

        abort_unless($subject->inVersion($values), 404);

        return response()->json(['tree' => $subject->ofVersion($values)]);
    }

    /**
     * Where the form is shown on the site, for the editor to say so before
     * the first change: every one of those places gets it.
     */
    public function usage(int $id, string $field, string $module): JsonResponse
    {
        [$record, $subject] = $this->target($module, $id, $field);

        abort_unless($subject instanceof FormSubject, 404);

        return response()->json(['places' => $subject->builder()->placesOf($record)]);
    }

    /**
     * Whether the page editor works on this field: a layout one the form lets change.
     *
     * @phpstan-assert-if-true LayoutField $field
     */
    private static function opens(Field $field): bool
    {
        return $field instanceof LayoutField && $field->isEditable();
    }

    /**
     * What the editor works on in a field, or null: a layout field or the
     * fields of a form, which the module's form lets change.
     */
    private static function subjectOf(Field $field): ?Subject
    {
        return match (true) {
            self::opens($field) => new LayoutSubject($field),
            $field instanceof FormBuilderField && $field->isEditable() => new FormSubject($field),
            default => null,
        };
    }

    /**
     * The record and what the editor works on in its field; 404 when the
     * module's form has no such field to change.
     *
     * @return array{0:Model&Administrable,1:Subject}
     */
    private function target(string $module, int $id, string $field, bool $lock = false): array
    {
        $model = $this->resources->modules()[$module];

        // A module whose records come from elsewhere is only read.
        abort_if(method_exists($model, 'isEditableInAdmin') && ! $model::isEditableInAdmin(), 403);

        $record = $model::query()->when($lock, static fn (Builder $query) => $query->lockForUpdate())->findOrFail($id);

        foreach ((new RecordWriter($model))->fields() as $one) {
            $subject = $one->getName() === $field && $one->shouldShowOnEdit() ? self::subjectOf($one) : null;

            if ($subject !== null) {
                return [$record, $subject];
            }
        }

        abort(404);
    }

    /**
     * Runs a step that changes things with the record locked, so that two
     * saves of one page take turns.
     *
     * @param  Closure(Model&Administrable,Subject):JsonResponse  $change
     */
    private function locked(string $module, int $id, string $field, Closure $change): JsonResponse
    {
        return DB::transaction(function () use ($module, $id, $field, $change): JsonResponse {
            return $change(...$this->target($module, $id, $field, lock: true));
        }, attempts: 3);
    }

    /**
     * What a step of the editor sends: the draft it has seen (null: none)
     * and, to save or publish, the tree and the fingerprint it started from.
     *
     * @return array{draft:int|string|null,tree?:array<array-key,mixed>|null,base?:string}
     */
    private function step(Request $request, bool $tree): array
    {
        return $request->validate([
            'draft' => ['present', 'nullable', 'integer'],
            'force' => ['boolean'],
            ...($tree ? [
                'tree' => ['present', 'nullable', 'array'],
                'base' => ['required', 'string', 'size:64'],
            ] : []),
        ]);
    }

    /**
     * @param  array{draft:int|string|null}  $data
     */
    private function seen(array $data): ?int
    {
        return $data['draft'] === null ? null : (int) $data['draft'];
    }

    /**
     * 422 with the problem of the value and the node it is in, or null.
     *
     * @param  array<array-key,mixed>|null  $tree
     */
    private function refusal(Subject $subject, ?array $tree, Model&Administrable $record, mixed $published, bool $complete): ?JsonResponse
    {
        $problem = $subject->problem($tree, $record, $published, $complete);

        return $problem === null ? null : response()->json($problem, 422);
    }

    private function conflict(string $kind, ?Revision $draft, Subject $subject, mixed $published): JsonResponse
    {
        return response()->json([
            'conflict' => $kind,
            'message' => __("atrium::builder.conflicts.{$kind}"),
            'draft' => $draft === null ? null : $this->described($draft, $subject, $published),
        ], 409);
    }

    /** The editor with nothing unpublished. */
    private function publishedState(Model&Administrable $record, Subject $subject, string $module): JsonResponse
    {
        $published = $subject->published($record);

        return response()->json([
            'tree' => $published,
            'published' => $published,
            'base' => $subject->fingerprint($published),
            'draft' => null,
            'versions' => $this->versions($record, $subject, $module),
        ]);
    }

    /**
     * @return array{id:int,at:string|null,author:string|null,stale:bool}
     */
    private function described(Revision $draft, Subject $subject, mixed $published): array
    {
        return [
            'id' => $draft->id,
            'at' => $draft->created_at?->toIso8601String(),
            'author' => $draft->author,
            // What is published changed since the draft was started from it.
            'stale' => $draft->base !== $subject->fingerprint($published),
        ];
    }

    /**
     * The versions in which the tree changed, newest first: saves that left
     * it as it was are not listed again.
     *
     * @return array<int,array{id:int,at:string|null,admin:string|null,source:string|null,url:string,current:bool}>
     */
    private function versions(Model&Administrable $record, Subject $subject, string $module): array
    {
        if (! $this->revisions->enabledFor($record::class)) {
            return [];
        }

        $name = $subject->name();
        $published = $subject->fingerprint($subject->published($record));
        $listed = [];
        $before = null;

        foreach ($this->revisions->of($record)->with('activity')->get()->reverse() as $version) {
            if (! $subject->inVersion($version->values)) {
                continue;
            }

            $print = $subject->fingerprint($subject->ofVersion($version->values));

            if ($print !== $before) {
                $listed[] = [
                    ...$version->summary(),
                    'url' => route("admin.{$module}.builder.version", ['id' => $record->getKey(), 'field' => $name, 'revision' => $version->id]),
                ];
            }

            $before = $print;
        }

        $newest = array_reverse($listed);

        // Only the newest of them can be what the site shows now: an older one
        // with the same tree is a version the page has come back to.
        return array_map(
            static fn (array $version, int $at): array => [...$version, 'current' => $at === 0 && $before === $published],
            $newest,
            array_keys($newest),
        );
    }

    /**
     * The page as the editor's frame takes it: none of its scripts runs
     * there, and its relative addresses start at the site.
     */
    private function framed(string $html): string
    {
        $head = '<meta http-equiv="Content-Security-Policy" content="script-src \'none\'"><base href="'.e(url('/')).'/">';

        // Right after the opening tag of the head, before anything it loads.
        if (preg_match('/<head\b[^>]*>/i', $html, $tag, PREG_OFFSET_CAPTURE) !== 1) {
            return $head.$html;
        }

        return substr_replace($html, $head, $tag[0][1] + strlen($tag[0][0]), 0);
    }

    private function adminName(): ?string
    {
        $user = auth()->guard(config('atrium.auth.guard', 'admin'))->user();

        return $user instanceof AdminUser ? $user->name : null;
    }
}
