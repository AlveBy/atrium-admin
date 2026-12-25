/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { ajaxHeaders, responseErrorMessage } from '../csrf'
import { t } from '../i18n'

/*
 * The frame of an editor's canvas: the server draws the record as the site
 * does, from what is being edited, and an iframe shows the result as wide as
 * the chosen screen, scaled down to the room there is. The page editor and
 * the form editor both stand on it.
 */

/**
 * The width of the page drawn for each screen; a smaller frame shows it scaled
 * down. A desktop is as wide as the frame, and never narrow enough to count as
 * a tablet (builder/layout.css of the theme).
 */
export const PAGES = { desktop: 1100, tablet: 768, phone: 375 }
const PAUSE = 400
// The width under which the styles of a form and of the blocks give every part a row of its own (40rem).
const STACKED = 640
// Room beside a form for the margins of its page.
const MARGINS = 64
// A frame scaled down further than this is not to be read or written in.
const READABLE = 0.75
export const NODES = '[data-block-id], [data-column-id], [data-section-id]'
// What the pointer is over, what is selected and the section around it: a
// dashed, a solid and a dotted frame, each with its name in words, so that no
// mark is told by colour. A white ring on both sides keeps the frame apart
// from any colour of the page; a section is framed inside its edges, which
// may be those of the window. Names stand above what they name, on the left
// for a block or a column and on the right for a section, so that neither
// covers the page nor the other.
export const MARKS = `
[data-section-id], [data-column-id], [data-block-id] { cursor: pointer; }
[data-builder-hover], [data-builder-parent], [data-builder-selected] { position: relative; z-index: 1; outline: 2px dotted #3046C5; outline-offset: 2px; box-shadow: 0 0 0 6px #ffffff; }
[data-builder-hover] { outline-style: dashed; }
[data-builder-selected] { z-index: 2; outline-style: solid; }
[data-section-id][data-builder-hover], [data-section-id][data-builder-parent], [data-section-id][data-builder-selected] { outline-offset: -4px; box-shadow: inset 0 0 0 8px #ffffff; }
[data-builder-hover]::before, [data-builder-parent]::before, [data-builder-selected]::before { position: absolute; bottom: calc(100% + 8px); left: -6px; z-index: 2147483647; padding: 2px 8px; border-radius: 6px; font: 600 12px/16px Inter, system-ui, sans-serif; white-space: nowrap; pointer-events: none; }
[data-section-id][data-builder-hover]::before, [data-section-id][data-builder-parent]::before, [data-section-id][data-builder-selected]::before { bottom: calc(100% + 4px); left: auto; right: 0; }
[data-builder-place^="below"]::before, [data-builder-place^="below"] > [data-builder-handle] { top: calc(100% + 8px); bottom: auto; }
[data-builder-place^="inside"]::before, [data-builder-place^="inside"] > [data-builder-handle] { top: 6px; bottom: auto; }
[data-builder-place$="-start"]::before, [data-builder-place$="-start"] > [data-builder-handle] { left: -6px; right: auto; }
[data-builder-place$="-end"]::before, [data-builder-place$="-end"] > [data-builder-handle] { left: auto; right: 0; }
[data-builder-place="inside-start"]::before, [data-builder-place="inside-start"] > [data-builder-handle] { left: 6px; }
[data-builder-place="inside-end"]::before, [data-builder-place="inside-end"] > [data-builder-handle] { right: 6px; }
[data-builder-parent]::before { content: attr(data-builder-parent); background: #ffffff; color: #3F4652; border: 1px solid #868D99; font-weight: 500; }
[data-builder-hover]::before { content: attr(data-builder-hover); background: #EEF1FD; color: #24379E; border: 1px dashed #3046C5; }
[data-builder-selected]::before { content: "\\2713  " attr(data-builder-selected); background: #3046C5; color: #ffffff; box-shadow: 0 0 0 2px #ffffff; }
[data-builder-editing] { outline: 4px double #3046C5; outline-offset: 2px; cursor: text; }
[data-builder-editing]::before { content: "\\270E  " attr(data-builder-editing); background: #ffffff; color: #24379E; border: 2px solid #3046C5; box-shadow: none; }
[contenteditable="true"] { outline: none; }
[data-builder-handle] { position: absolute; top: auto; bottom: calc(100% + 8px); left: -6px; z-index: 2147483647; box-sizing: border-box; max-width: calc(100% + 12px); margin: 0; padding: 2px 8px; overflow: hidden; text-overflow: ellipsis; border: 0; border-radius: 6px; background: #3046C5; color: #ffffff; box-shadow: 0 0 0 2px #ffffff; font: 600 12px/16px Inter, system-ui, sans-serif; white-space: nowrap; cursor: grab; touch-action: none; }
[data-builder-handled]:not([data-builder-editing])::before { display: none; }
[data-builder-editing] > [data-builder-handle] { display: none; }
@media (pointer: coarse) { [data-builder-handle] { padding: 14px 12px; font-size: 14px; } }
[data-builder-dragging], [data-builder-dragging] * { cursor: grabbing !important; user-select: none; }
[data-builder-dragging] [data-column-id] { min-height: 3.5rem; outline: 2px dashed #868D99; outline-offset: -2px; }
[data-builder-dragging] [data-column-id][data-builder-target] { outline: 3px solid #3046C5; }
[data-builder-lifted] { opacity: 0.45; outline: 2px dashed #3046C5; outline-offset: 2px; }
[data-builder-drop] { position: fixed; z-index: 2147483646; height: 6px; border-radius: 3px; background: #3046C5; box-shadow: 0 0 0 2px #ffffff; pointer-events: none; }
[data-builder-drop]::before { content: attr(data-builder-drop); position: absolute; bottom: 10px; left: 0; padding: 2px 8px; border: 2px solid #3046C5; border-radius: 6px; background: #ffffff; color: #24379E; font: 600 12px/16px Inter, system-ui, sans-serif; white-space: nowrap; }
[data-builder-drop][data-builder-full] { background: #3F4652; }
[data-builder-drop][data-builder-full]::before { border-color: #3F4652; color: #3F4652; }
`

/** The boxes of every word of the page, where the name of a framed part must not lie. */
function wordBoxes(page) {
    const boxes = []
    const walker = page.createTreeWalker(page.body, NodeFilter.SHOW_TEXT)
    const range = page.createRange()

    while (walker.nextNode()) {
        const text = walker.currentNode

        if (!text.nodeValue.trim() || ['SCRIPT', 'STYLE', 'NOSCRIPT'].includes(text.parentElement?.tagName) || text.parentElement?.closest('[data-builder-handle]')) continue

        range.selectNodeContents(text)
        boxes.push(...[...range.getClientRects()].filter((box) => box.width && box.height))
    }

    return boxes
}

/**
 * Puts the name of a framed part where it hides no word of the page: above it, as it
 * stands, else on the other side of the same edge, under it, or inside it. Of the places,
 * the first that is on the page and over no word is taken; when there is none, the one
 * that hides least. Nothing is moved: the name is drawn over the page, not in it. The name that is also the handle of a block is one chip.
 */
export function placeName(node) {
    const page = node.ownerDocument
    const view = page.defaultView
    const handle = node.querySelector(':scope > [data-builder-handle]')
    const style = view.getComputedStyle(node, '::before')
    const px = (value) => parseFloat(value) || 0

    node.removeAttribute('data-builder-place')

    // A name that is the handle is a button of its own; the others are drawn by the frame.
    const width = handle ? handle.getBoundingClientRect().width : px(style.width) + px(style.paddingLeft) + px(style.paddingRight) + px(style.borderLeftWidth) + px(style.borderRightWidth)
    const height = handle ? handle.getBoundingClientRect().height : px(style.height) + px(style.paddingTop) + px(style.paddingBottom) + px(style.borderTopWidth) + px(style.borderBottomWidth)

    if (!width || !height) return

    const box = node.getBoundingClientRect()
    const gap = node.dataset.sectionId === undefined ? 8 : 4
    const side = node.dataset.sectionId === undefined ? 'start' : 'end'
    const other = side === 'start' ? 'end' : 'start'
    const words = wordBoxes(page)
    const room = page.documentElement.clientWidth
    const places = [['above', side], ['above', other], ['below', side], ['below', other], ['inside', side], ['inside', other]]
    let best = null

    for (const [row, edge] of places) {
        const top = row === 'above' ? box.top - gap - height : row === 'below' ? box.bottom + gap : box.top + 6
        const left = edge === 'start' ? box.left + (row === 'inside' ? 6 : -6) : box.right - width - (row === 'inside' ? 6 : 0)
        const seen = top + view.scrollY >= 0 && left >= 0 && left + width <= room
        // Two pixels around, for the ring the name has.
        const hidden = words.reduce((sum, word) => {
            const across = Math.min(word.right, left + width + 2) - Math.max(word.left, left - 2)
            const down = Math.min(word.bottom, top + height + 2) - Math.max(word.top, top - 2)

            return across > 0 && down > 0 ? sum + across * down : sum
        }, seen ? 0 : 1e9)

        if (best === null || hidden < best.hidden) best = { row, edge, hidden }

        if (hidden === 0) break
    }

    if (best.row !== 'above' || best.edge !== side) node.setAttribute('data-builder-place', `${best.row}-${best.edge}`)
}

/**
 * The frame's state: `url` takes the draft to be drawn as `body()` says,
 * `screen()` is the screen shown. With `fit` ({ min, max }) the page is as
 * wide as the room there is, within those widths, and is not scaled down: a
 * form is read at its own size, and on the phone screen at a phone's width. `fit.page()` may
 * give how wide another page draws the form, `{ width, viewport }`: the frame is then wide
 * enough, or narrow enough, for the form to wrap as it does there, and `paged` tells that
 * width; it stays null where the frame would be too small to read. Draws once mounted; `schedule()` draws
 * again a moment after the last change, keeping the frame's scroll, and `withdraw()` takes that
 * back while the new page has not come.
 */
export function useFrame({ url, body, screen, fit = null }) {
    const box = ref(null)
    const frame = ref(null)
    const html = ref('')
    const state = ref('loading')
    const error = ref('')
    const width = ref(PAGES.desktop)

    const paged = computed(() => {
        const page = fit?.page?.()

        if (!page || screen?.() === 'phone') return null

        // A visitor's screen past the stacked width stays past it, however little room there is here.
        const across = page.viewport > STACKED ? Math.max(STACKED + 1, Math.min(fit.max, width.value), Math.ceil(page.width) + MARGINS) : page.viewport

        return width.value / across >= READABLE ? { frame: across, width: page.width } : null
    })
    const wide = computed(() => {
        if (paged.value) return paged.value.frame

        if (fit) {
            const room = Math.min(fit.max, Math.max(fit.min, width.value))

            // A phone's width, when that is what is asked for and there is more room.
            return screen?.() === 'phone' ? Math.min(PAGES.phone, room) : room
        }

        return screen() === 'desktop' ? Math.max(width.value, PAGES.desktop) : PAGES[screen()]
    })
    const scale = computed(() => Math.min(1, width.value / wide.value))
    const size = computed(() => ({
        width: `${wide.value}px`,
        height: `${100 / scale.value}%`,
        left: `${Math.max(0, (width.value - wide.value * scale.value) / 2)}px`,
        transform: `scale(${scale.value})`,
    }))

    let timer = null
    let request = null
    let scrolled = 0
    let observer = null
    // A new page is in the frame and has not loaded yet.
    let coming = false

    async function draw() {
        request?.abort()
        const mine = new AbortController()
        request = mine

        try {
            const response = await fetch(url(), {
                method: 'POST',
                headers: ajaxHeaders({ 'Content-Type': 'application/json' }),
                body: JSON.stringify(body()),
                signal: mine.signal,
            })

            if (!response.ok) {
                throw new Error(await responseErrorMessage(response, t('builder.preview.failed')))
            }

            const page = await response.text()

            if (mine !== request) return

            error.value = ''

            // The same page again: the frame stays, and tells of no load.
            if (page === html.value) {
                state.value = 'ready'
                return
            }

            scrolled = frame.value?.contentWindow?.scrollY ?? 0
            holdKeys()
            coming = true
            html.value = page
        } catch (problem) {
            if (mine !== request) return

            error.value = problem instanceof TypeError ? t('builder.preview.failed') : problem.message
            state.value = 'failed'
        }
    }

    function schedule() {
        state.value = 'loading'
        clearTimeout(timer)
        timer = setTimeout(draw, PAUSE)
    }

    /** Gives up a drawing asked for, for the page to stay as it is; false where the new page is already on its way into the frame. */
    function withdraw() {
        if (coming) return false

        clearTimeout(timer)
        request?.abort()
        request = null
        state.value = 'ready'

        return true
    }

    /** A new page hears no keys until it has loaded: the box around the frame takes them to the editor meanwhile. */
    function holdKeys() {
        if (document.activeElement !== frame.value) return

        box.value.tabIndex = -1
        // The frame shows no ring of its own, so neither does the box that stands in for it.
        box.value.style.outline = 'none'
        box.value.focus({ preventScroll: true })
    }

    /** Puts the frame back as it was before it was drawn again: scrolled, and with the keys unless they went elsewhere. */
    function restore() {
        coming = false

        // The fields of the page are drawn, not filled in: a caret in one of them would take the editor's keys.
        frame.value.contentDocument.querySelectorAll('input, textarea, select').forEach((control) => {
            control.tabIndex = -1
            control.style.pointerEvents = 'none'
        })

        frame.value.contentWindow.scrollTo(0, scrolled)

        if (document.activeElement === box.value) frame.value.focus({ preventScroll: true })
    }

    onMounted(() => {
        observer = new ResizeObserver(([entry]) => { width.value = entry.contentRect.width || PAGES.desktop })
        observer.observe(box.value)
        draw()
    })

    onBeforeUnmount(() => {
        clearTimeout(timer)
        request?.abort()
        request = null
        observer?.disconnect()
    })

    return { box, frame, html, state, error, scale, size, wide, paged, draw, schedule, withdraw, restore }
}
