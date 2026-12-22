/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/*
 * What the form editor holds of a form, for the draft (Support/draft.js) to
 * work on: `{ builder: [fields], button_label: {lang: text}, success_message: {lang: text} }`.
 * A field is marked `_key` by the list of fields (FormBuilderField), which
 * the drafts and versions never need: they are left out of every comparison.
 */

const isObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value)

let counted = 0
const started = Date.now().toString(36)

/**
 * The form as the editor holds it: every field with a key of its own (one it
 * has keeps it; a key of an earlier visit is told apart by the time), the
 * texts of the form there.
 */
export function prepared(value) {
    const form = isObject(value) ? value : {}

    return {
        ...form,
        builder: (Array.isArray(form.builder) ? form.builder : []).map((item) => ({ ...item, _key: item._key ?? `e${started}${++counted}` })),
        button_label: isObject(form.button_label) ? form.button_label : {},
        success_message: isObject(form.success_message) ? form.success_message : {},
    }
}

const print = (value) => JSON.stringify(value ?? null, (name, part) => (name === '_key' ? undefined : part))

/** Whether two forms are the same one. */
export function same(one, other) {
    return print(one) === print(other)
}

/** The mark of a field in the page: its number, or its key while it is not saved. */
export const markOf = (item) => String(item.id ?? item._key)

/** The field of a mark, with its place, or null. */
export function locate(form, mark) {
    const index = (form?.builder ?? []).findIndex((item) => markOf(item) === mark)

    return index < 0 ? null : { index, node: form.builder[index] }
}

/** The paths of the leaves that differ between two values. */
function differences(one, other, path, found) {
    if (isObject(one) && isObject(other)) {
        for (const key of new Set([...Object.keys(one), ...Object.keys(other)])) {
            if (key !== '_key') differences(one[key], other[key], [...path, key], found)
        }
    } else if (Array.isArray(one) && Array.isArray(other) && one.length === other.length) {
        one.forEach((part, at) => differences(part, other[at], [...path, at], found))
    } else if (print(one) !== print(other)) {
        found.push(path)
    }

    return found
}

/**
 * What was typed between two forms: the place of the one text that differs
 * ("builder.1.label.en"), and null when more differs, or the fields do not
 * keep their order. Typing in one place is one step of the history.
 */
export function typed(before, after) {
    const one = (before?.builder ?? []).map(markOf)
    const other = (after?.builder ?? []).map(markOf)

    if (one.length !== other.length || one.some((mark, at) => mark !== other[at])) return null

    const found = differences(before, after, [], [])
    const isText = found.length === 1 && ['label', 'hint', 'placeholder', 'options', 'button_label', 'success_message'].includes(String(found[0].find((part) => typeof part === 'string' && part !== 'builder')))

    return isText ? found[0].join('.') : null
}

/** The text of a language, or of the default one where it is not written; as the site draws it. */
export function said(values, language, fallback) {
    const texts = isObject(values) ? values : {}

    return [language, fallback].map((code) => texts[code]).find((value) => typeof value === 'string' && value.trim() !== '') ?? ''
}

/** The options of a text, one to a line, as the list shows them. */
export function linesOf(text) {
    return [...new Set(String(text ?? '').split(/\r?\n/).map((line) => line.trim()).filter(Boolean))]
}
