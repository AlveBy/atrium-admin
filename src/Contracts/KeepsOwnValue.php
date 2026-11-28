<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * A form field whose value is not a column of the record: it lives in rows of
 * its own (a record's places in the menus, the old addresses that lead to
 * it). The field reads it and writes it; the panel does the rest as for any
 * field: it is validated, saved in one transaction with the record, shown by
 * the API, kept in the activity log and the versions, and put back by
 * "Restore". An import cannot fill it.
 *
 * A save that does not send the field leaves its rows as they are.
 */
interface KeepsOwnValue
{
    /**
     * The value as the form shows it, in a stable order: the log compares two
     * readings to tell whether it changed.
     *
     * @return array<int|string,mixed>
     */
    public function readValue(Model $record): array;

    /**
     * Writes what the form sent, inside the save's transaction, the record
     * already saved; a value sent empty arrives as an empty array. It passed
     * the field's validation, but may be an old version being restored: skip
     * what can no longer be put back, and ignore what this administrator may
     * not change.
     *
     * @throws ValidationException to refuse the whole save
     */
    public function writeValue(Model $record, mixed $value): void;

    /**
     * The value as the API documentation describes it.
     *
     * @return array{schema:array<string,mixed>,note:string}
     */
    public function valueSchema(): array;
}
