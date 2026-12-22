/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/*
 * What writing in the frame needs of any text: the formats of the bar, the
 * caret put where the pointer was, and the text as it is kept.
 */

// The formats of the bar, each named in words; `is` tells whether the caret is in it.
export const FORMATS = [
    { key: 'bold', command: 'bold', mark: 'B', is: (state) => state.bold },
    { key: 'italic', command: 'italic', mark: 'I', is: (state) => state.italic },
    { key: 'heading', command: 'formatBlock', value: '<h2>', mark: 'H2', is: (state) => state.block === 'h2' },
    { key: 'subheading', command: 'formatBlock', value: '<h3>', mark: 'H3', is: (state) => state.block === 'h3' },
    { key: 'paragraph', command: 'formatBlock', value: '<p>', mark: '¶', is: (state) => state.block === 'p' },
    { key: 'list', command: 'insertUnorderedList', mark: '•', is: (state) => state.list },
    { key: 'numbered', command: 'insertOrderedList', mark: '1.', is: (state) => state.numbered },
    { key: 'link', mark: '↗', is: (state) => state.link },
]

/** Puts the caret where the pointer was, else at the end of the text. */
export function place(page, content, point) {
    let range = point ? page.caretRangeFromPoint?.(point.x, point.y) ?? null : null

    if (!range && point && page.caretPositionFromPoint) {
        const found = page.caretPositionFromPoint(point.x, point.y)

        if (found) {
            range = page.createRange()
            range.setStart(found.offsetNode, found.offset)
        }
    }

    if (!range || !content.contains(range.startContainer)) {
        range = page.createRange()
        range.selectNodeContents(content)
        range.collapse(false)
    }

    const selection = page.getSelection()
    selection.removeAllRanges()
    selection.addRange(range)
}

/** The text as it is kept: what the browser adds for its own sake left out. */
export function cleaned(content) {
    const copy = content.cloneNode(true)

    copy.querySelectorAll('[style]').forEach((node) => node.removeAttribute('style'))
    copy.querySelectorAll('span:not([class]), font').forEach((node) => node.replaceWith(...node.childNodes))

    return copy.innerHTML
}
