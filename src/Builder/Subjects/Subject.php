<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Builder\Subjects;

use Atrium\Admin\Contracts\Administrable;
use Atrium\Admin\Fields\Field;
use Illuminate\Database\Eloquent\Model;

/**
 * What the editor of a record works on: the tree of a layout field, the
 * fields of a form. The editor's draft, publishing and versions are the same
 * for both (BuilderController); this says how one of them is held, checked,
 * saved and drawn.
 *
 * The value is the editor's: a tree, or for a form an array of the record's
 * attributes the editor sets (its fields and the texts beside them). A draft
 * of it waits under the name of the field.
 */
interface Subject
{
    /** The field of the module's form this edits, for the editor to describe it. */
    public function field(): Field;

    /** The name a draft and a version hold the value under. */
    public function name(): string;

    /** What the record holds now. */
    public function published(Model&Administrable $record): mixed;

    /** Tells values apart, whatever the order of their keys. */
    public function fingerprint(mixed $value): string;

    /**
     * What is wrong with the value and, when it is in one part of it, the id
     * of that part; null when it is sound. A draft ($complete false) may be
     * unfinished, only not unsound.
     *
     * @return array{message:string,node:string|null}|null
     */
    public function problem(mixed $value, Model&Administrable $record, mixed $published, bool $complete): ?array;

    /**
     * The values the module's form is given to publish the value.
     *
     * @return array<string,mixed>
     */
    public function written(mixed $value): array;

    /** Puts the value on the record in memory, as the preview draws it. Nothing is saved. */
    public function apply(Model&Administrable $record, mixed $value): void;

    /**
     * Whether a version of the record (its values) holds the value.
     *
     * @param  array<string,mixed>  $values
     */
    public function inVersion(array $values): bool;

    /**
     * The value a version holds.
     *
     * @param  array<string,mixed>  $values
     */
    public function ofVersion(array $values): mixed;
}
