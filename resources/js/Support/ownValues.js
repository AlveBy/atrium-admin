/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/**
 * A field marked `sendOnlyChanges` (a record's places in the menus, the old
 * addresses that lead to it) shows rows that are edited elsewhere too, so it
 * is sent only when changed here: an untouched list must not put back what was
 * changed there while the form was open.
 *
 * An emptied list goes as "": a form with a file is sent as multipart, which
 * has no way to write an empty list.
 *
 * Called with the form's starting values; returns the transform for the
 * submit, or null when the form has no such field.
 */
export function onlyChanged(fields, initialData) {
    const untouched = fields
        .filter((field) => field.sendOnlyChanges)
        .map((field) => [field.name, JSON.stringify(initialData[field.name])]);

    if (!untouched.length) return null;

    return (data) => {
        const sent = { ...data };

        untouched.forEach(([name, was]) => {
            if (JSON.stringify(sent[name]) === was) delete sent[name];
            else if (Array.isArray(sent[name]) && !sent[name].length) sent[name] = '';
        });

        return sent;
    };
}
