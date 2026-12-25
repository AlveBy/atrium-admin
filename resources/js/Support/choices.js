/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/*
 * The typed choices of a list, one to a line, as the form editor changes them
 * on the form. In a list that depends on another a line "[answer]" says the
 * answer of the list above that the lines under it are offered for, as the
 * site reads them (Atrium\Forms\Choices\Choices).
 *
 * `answers` are those of the list above, `{ value, label }`, or null where the
 * list depends on none.
 */

const heading = (line) => /^\[(.+)\]$/.exec(line.trim())?.[1].trim() ?? null

/** The answer a heading means: its value, or else its name. */
const meant = (answers, text) => (answers.find((answer) => answer.value === text) ?? answers.find((answer) => answer.label === text))?.value ?? null

/** The lines of a text that say something. */
export const linesOf = (text) => String(text ?? '').split(/\r\n|\r|\n/).filter((line) => line.trim() !== '')

/**
 * The choices as they are offered: one group of them all, or one for every
 * answer of the list above, in its order, and before them the lines no answer
 * offers (`lost`). A group holds the places of its lines, the place a new one
 * takes, and the heading to write there first where it has none yet.
 */
export function groupsOf(lines, answers) {
    if (!answers) return [{ answer: null, lost: false, rows: lines.map((line, at) => at), end: lines.length, heading: null }]

    const groups = new Map(answers.map((answer) => [answer.value, { answer, lost: false, rows: [], end: null, heading: null }]))
    const lost = { answer: null, lost: true, rows: [], end: null, heading: null }
    let under = lost

    lines.forEach((line, at) => {
        const name = heading(line)

        if (name === null) {
            under.rows.push(at)
        } else {
            under = groups.get(meant(answers, name)) ?? lost
        }

        under.end = at + 1
    })

    for (const group of groups.values()) {
        if (group.end !== null) continue

        // By its name, unless another answer is called so.
        const { value, label } = group.answer

        group.end = lines.length
        group.heading = `[${meant(answers, label) === value ? label : value}]`
    }

    return [...(lost.rows.length ? [lost] : []), ...groups.values()]
}

/** The lines without the one at a place, and without the heading it leaves with nothing under it. */
export function without(lines, at) {
    const left = lines.filter((line, place) => place !== at)
    const alone = at > 0 && heading(left[at - 1]) !== null && (at === left.length || heading(left[at]) !== null)

    return alone ? left.filter((line, place) => place !== at - 1) : left
}

/** The lines without the emptied ones. */
export function filled(lines) {
    let left = lines

    for (let at = left.length - 1; at >= 0; at--) {
        if (at < left.length && left[at].trim() === '') left = without(left, at)
    }

    return left
}

/** The line at a place changes places with the one before or after it in its group: the lines and its new place, or null at the end of the group. */
export function moved(lines, answers, at, by) {
    const rows = groupsOf(lines, answers).find((group) => group.rows.includes(at))?.rows
    const to = rows?.[rows.indexOf(at) + by]

    if (to === undefined) return null

    const left = [...lines]

    ;[left[at], left[to]] = [left[to], left[at]]

    return { lines: left, at: to }
}
