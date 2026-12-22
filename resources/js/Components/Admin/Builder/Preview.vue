<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import FileManager from '../FileManager.vue'
import { SMALL_BUTTON } from './classes'
import * as layout from '../../../Support/layoutTree'
import { ajaxHeaders, responseErrorMessage } from '../../../Support/csrf'
import { letterOf } from '../../../Support/shortcut'
import { t } from '@atrium/Support/i18n'

/*
 * The page as the site draws it: the server renders the tree of the editor
 * with the theme, and a frame shows the result. The part under the pointer is
 * framed and named, a click picks it; links and forms of the page do nothing
 * here, and its scripts do not run (the server forbids them). The frame is as
 * wide as the chosen screen, so the page lays itself out as it would there.
 * As the canvas of the editor it takes the height of the window.
 *
 * A text is edited where it stands: a click on the text that is selected, or
 * "Edit text", makes it writable in the frame, with a bar of formats above.
 * What is typed goes into the settings of the block at once, in the language
 * shown, and nothing of the frame is redrawn until the writing ends, so that
 * the caret stays. A text that holds an inserted form or block is not written
 * here, since the frame shows what those draw, not what the text holds.
 * The address of a link (the button, or Ctrl+K) is asked for as the panel's
 * text field asks for it.
 *
 * A picture is changed where it stands too: a click on the picture that is
 * selected, or "Change image", opens the library of files, and the file taken
 * from it takes the place of the picture. Its description and caption are
 * written in a bar above the page, in the language shown.
 *
 * Blocks are arranged on the page: the library above it offers the block types,
 * to be dragged onto the page or pressed to go after what is selected, and the
 * selected block is dragged by its handle. The pointer is followed here, not by
 * the browser's drag and drop, so one drag runs from the page around the frame
 * into the frame and on touch screens alike: where the block would land is
 * drawn in the page with a word, and nothing is changed until the pointer is
 * let go over a column with room. Every drag has buttons: a pressed type is
 * added, and the selected block steps up and down.
 */
const props = defineProps({
    url: { type: String, required: true },
    tree: { type: [Object, Array, String], default: null },
    language: { type: String, required: true },
    selected: { type: String, default: null },
    screen: { type: String, default: 'desktop' },
    // The name of a node by its id: "Section 2", "Text".
    nameOf: { type: Function, required: true },
    canvas: { type: Boolean, default: false },
    // Whether what is typed may be kept: not for a record that is only read.
    editable: { type: Boolean, default: false },
    // The block types, { type, label }, and how many blocks a column takes.
    types: { type: Array, default: () => [] },
    maxBlocks: { type: Number, default: 100 },
    // Whether the column a pressed type would go into has no room.
    full: { type: Boolean, default: false },
})

const emit = defineEmits(['select', 'drawn', 'edit', 'add', 'drop', 'move', 'step', 'key'])

/**
 * The width of the page drawn for each screen; a smaller frame shows it scaled
 * down. A desktop is as wide as the frame, and never narrow enough to count as
 * a tablet (builder/layout.css of the theme).
 */
const PAGES = { desktop: 1100, tablet: 768, phone: 375 }
const PAUSE = 400
const NODES = '[data-block-id], [data-column-id], [data-section-id]'
// What the pointer is over, what is selected and the section around it: a
// dashed, a solid and a dotted frame, each with its name in words, so that no
// mark is told by colour. A white ring on both sides keeps the frame apart
// from any colour of the page; a section is framed inside its edges, which
// may be those of the window. Names stand above what they name, on the left
// for a block or a column and on the right for a section, so that neither
// covers the page nor the other.
const MARKS = `
[data-section-id], [data-column-id], [data-block-id] { cursor: pointer; }
[data-builder-hover], [data-builder-parent], [data-builder-selected] { position: relative; z-index: 1; outline: 2px dotted #3046C5; outline-offset: 2px; box-shadow: 0 0 0 6px #ffffff; }
[data-builder-hover] { outline-style: dashed; }
[data-builder-selected] { z-index: 2; outline-style: solid; }
[data-section-id][data-builder-hover], [data-section-id][data-builder-parent], [data-section-id][data-builder-selected] { outline-offset: -4px; box-shadow: inset 0 0 0 8px #ffffff; }
[data-builder-hover]::before, [data-builder-parent]::before, [data-builder-selected]::before { position: absolute; bottom: calc(100% + 8px); left: -6px; z-index: 2147483647; padding: 2px 8px; border-radius: 6px; font: 600 12px/16px Inter, system-ui, sans-serif; white-space: nowrap; pointer-events: none; }
[data-section-id][data-builder-hover]::before, [data-section-id][data-builder-parent]::before, [data-section-id][data-builder-selected]::before { bottom: calc(100% + 4px); left: auto; right: 0; }
[data-builder-parent]::before { content: attr(data-builder-parent); background: #ffffff; color: #3F4652; border: 1px solid #868D99; font-weight: 500; }
[data-builder-hover]::before { content: attr(data-builder-hover); background: #EEF1FD; color: #24379E; border: 1px dashed #3046C5; }
[data-builder-selected]::before { content: "\\2713  " attr(data-builder-selected); background: #3046C5; color: #ffffff; box-shadow: 0 0 0 2px #ffffff; }
[data-builder-editing] { outline: 4px double #3046C5; outline-offset: 2px; cursor: text; }
[data-builder-editing]::before { content: "\\270E  " attr(data-builder-editing); background: #ffffff; color: #24379E; border: 2px solid #3046C5; box-shadow: none; }
[contenteditable="true"] { outline: none; }
[data-builder-handle] { position: absolute; top: calc(100% + 8px); left: -6px; z-index: 2147483647; margin: 0; padding: 2px 8px; border: 2px solid #3046C5; border-radius: 6px; background: #ffffff; color: #24379E; font: 600 12px/16px Inter, system-ui, sans-serif; white-space: nowrap; cursor: grab; touch-action: none; }
[data-builder-dragging], [data-builder-dragging] * { cursor: grabbing !important; user-select: none; }
[data-builder-dragging] [data-column-id] { min-height: 3.5rem; outline: 2px dashed #868D99; outline-offset: -2px; }
[data-builder-dragging] [data-column-id][data-builder-target] { outline: 3px solid #3046C5; }
[data-builder-lifted] { opacity: 0.45; outline: 2px dashed #3046C5; outline-offset: 2px; }
[data-builder-drop] { position: fixed; z-index: 2147483646; height: 6px; border-radius: 3px; background: #3046C5; box-shadow: 0 0 0 2px #ffffff; pointer-events: none; }
[data-builder-drop]::before { content: attr(data-builder-drop); position: absolute; bottom: 10px; left: 0; padding: 2px 8px; border: 2px solid #3046C5; border-radius: 6px; background: #ffffff; color: #24379E; font: 600 12px/16px Inter, system-ui, sans-serif; white-space: nowrap; }
[data-builder-drop][data-builder-full] { background: #3F4652; }
[data-builder-drop][data-builder-full]::before { border-color: #3F4652; color: #3F4652; }
`
// How much of a section's heading its name takes.
const HEADING = 40
// The formats of the bar, each named in words; `is` tells whether the caret is in it.
const FORMATS = [
    { key: 'bold', command: 'bold', mark: 'B', is: (state) => state.bold },
    { key: 'italic', command: 'italic', mark: 'I', is: (state) => state.italic },
    { key: 'heading', command: 'formatBlock', value: '<h2>', mark: 'H2', is: (state) => state.block === 'h2' },
    { key: 'subheading', command: 'formatBlock', value: '<h3>', mark: 'H3', is: (state) => state.block === 'h3' },
    { key: 'paragraph', command: 'formatBlock', value: '<p>', mark: '¶', is: (state) => state.block === 'p' },
    { key: 'list', command: 'insertUnorderedList', mark: '•', is: (state) => state.list },
    { key: 'numbered', command: 'insertOrderedList', mark: '1.', is: (state) => state.numbered },
    { key: 'link', mark: '↗', is: (state) => state.link },
]

const box = ref(null)
const frame = ref(null)
const html = ref('')
const state = ref('loading')
const error = ref('')
const width = ref(PAGES.desktop)

const page = computed(() => (props.screen === 'desktop' ? Math.max(width.value, PAGES.desktop) : PAGES[props.screen]))
const scale = computed(() => Math.min(1, width.value / page.value))
const size = computed(() => ({
    width: `${page.value}px`,
    height: `${100 / scale.value}%`,
    left: `${Math.max(0, (width.value - page.value * scale.value) / 2)}px`,
    transform: `scale(${scale.value})`,
}))

let timer = null
let request = null
let scrolled = 0
let observer = null

// The id of the text being written, the formats at the caret and what the frame holds of it.
const editing = ref(null)
const active = ref({})
let editedEl = null
let before = ''
let typed = false
let own = false
let stop = null

// Whether the library of files is open, to take the picture of the selected block from.
const library = ref(false)
// Whether the address of a link is being asked for: the writing waits for it.
let asking = false
let asked = 0
// Whether the shelf of block types is open, and the drag in progress.
const shelf = ref(false)
const dragging = ref('')
let drag = null
let spent = false

const isObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value)
const fallback = computed(() => (usePage().props.contentLocales || []).find((language) => language.default)?.code)
// The block selected, if it is a text.
const text = computed(() => {
    const at = layout.locate(props.tree, props.selected)

    return at?.kind === 'block' && at.node.type === 'text' ? at.node : null
})

/** The text in the language shown, or in the default one where it is not written, as the page is drawn. */
function textOf(node) {
    const values = isObject(node?.settings?.html) ? node.settings.html : {}

    return [props.language, fallback.value].map((code) => values[code]).find((value) => typeof value === 'string' && value.trim() !== '') ?? ''
}

// The block selected, if it is a picture.
const picture = computed(() => {
    const at = layout.locate(props.tree, props.selected)

    return at?.kind === 'block' && at.node.type === 'picture' ? at.node : null
})
const picturing = computed(() => props.canvas && props.editable && picture.value !== null)

const arranging = computed(() => props.canvas && props.editable)
// Where the selected block stands among those of its column, for its buttons.
const block = computed(() => {
    const at = layout.locate(props.tree, props.selected)

    return arranging.value && at?.kind === 'block' ? { first: at.b === 0, last: at.b === layout.blocksOf(at.column).length - 1 } : null
})

/** What is written of a picture in the language shown; empty where only the default language has it. */
function said(name) {
    const values = picture.value?.settings?.[name]

    return isObject(values) && typeof values[props.language] === 'string' ? values[props.language] : ''
}

function say(name, value) {
    const values = picture.value.settings?.[name]

    emit('edit', { id: props.selected, name, value: { ...(isObject(values) ? values : {}), [props.language]: value } })
}

function choose(file) {
    if (file?.url && picture.value) {
        emit('edit', { id: props.selected, name: 'image', value: file.url })
    }
}

function closeLibrary() {
    library.value = false
    nextTick(() => document.querySelector('[data-control="change-image"]')?.focus())
}

const embedded = computed(() => text.value !== null && /data-atrium-embed/i.test(textOf(text.value)))
const writable = computed(() => props.canvas && props.editable && text.value !== null && !embedded.value)

async function draw() {
    request?.abort()
    const mine = new AbortController()
    request = mine

    try {
        const response = await fetch(props.url, {
            method: 'POST',
            headers: ajaxHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ tree: props.tree ?? null, language: props.language }),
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

const idOf = (node) => node.dataset.blockId ?? node.dataset.columnId ?? node.dataset.sectionId

/** The name of a node of the page; a section adds the start of its first heading. */
function nameOfNode(node) {
    const name = props.nameOf(idOf(node))
    const heading = node.dataset.blockId === undefined && node.dataset.columnId === undefined
        ? node.querySelector('h1, h2, h3, h4')?.textContent.replace(/\s+/g, ' ').trim()
        : ''

    if (!name || !heading) return name

    return `${name} · ${heading.length > HEADING ? `${heading.slice(0, HEADING - 1).trimEnd()}…` : heading}`
}

function picked(event) {
    // The caret goes where the writing was clicked.
    if (editedEl?.contains(event.target)) return

    event.preventDefault()
    event.stopPropagation()

    // The handle of a block is for dragging, not a part of the page to pick; and the click that ends a drag picks nothing.
    if (spent || event.target.closest?.('[data-builder-handle]')) return

    const node = event.target.closest?.(NODES)

    if (!node) return

    const id = idOf(node)

    if (id === editing.value) return

    end()

    if (event.type === 'click' && id === props.selected && writable.value) {
        begin(id, { x: event.clientX, y: event.clientY })
        return
    }

    if (event.type === 'click' && id === props.selected && picturing.value) {
        library.value = true
        return
    }

    emit('select', id)
}

/** Puts the caret where the pointer was, else at the end of the text. */
function place(page, content, point) {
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
function cleaned(content) {
    const copy = content.cloneNode(true)

    copy.querySelectorAll('[style]').forEach((node) => node.removeAttribute('style'))
    copy.querySelectorAll('span:not([class]), font').forEach((node) => node.replaceWith(...node.childNodes))

    return copy.innerHTML
}

function push() {
    const values = layout.locate(props.tree, editing.value)?.node.settings?.html

    own = true
    emit('edit', { id: editing.value, name: 'html', value: { ...(isObject(values) ? values : {}), [props.language]: cleaned(editedEl) } })
    nextTick(() => { own = false })
}

/** The formats at the caret, for the bar. */
function look() {
    const page = frame.value?.contentDocument

    if (!page || !editedEl || !editedEl.contains(page.getSelection()?.anchorNode)) return

    active.value = {
        link: Boolean(linkAt(page)),
        bold: page.queryCommandState('bold'),
        italic: page.queryCommandState('italic'),
        block: String(page.queryCommandValue('formatBlock')).toLowerCase(),
        list: page.queryCommandState('insertUnorderedList'),
        numbered: page.queryCommandState('insertOrderedList'),
    }
}

/** The link the caret stands in, if any. */
function linkAt(page) {
    const node = page.getSelection().anchorNode
    const link = (node?.nodeType === 1 ? node : node?.parentElement)?.closest('a')

    return link && editedEl.contains(link) ? link : null
}

/**
 * Links the words selected, or the link the caret is in, to an address asked
 * for; an empty one takes their link away.
 */
function askLink() {
    const page = frame.value.contentDocument
    const selection = page.getSelection()
    const link = linkAt(page)

    // With nothing selected there is nothing to make a link of.
    if (!editedEl.contains(selection.anchorNode) || (selection.isCollapsed && !link)) return

    const range = selection.getRangeAt(0).cloneRange()

    asking = true
    const url = window.prompt(t('fields.editor.link_prompt'), link?.getAttribute('href') ?? '')?.trim()
    editedEl.focus()
    // The browser may tell the writing it lost the focus only after the question is closed.
    clearTimeout(asked)
    asked = setTimeout(() => { asking = false }, 500)

    if (link && range.collapsed) {
        range.selectNodeContents(link)
    }

    selection.removeAllRanges()
    selection.addRange(range)

    // Given up, or an address that would run something when pressed.
    if (url === undefined || /^(javascript|data|vbscript):/i.test(url)) return

    page.execCommand(url ? 'createLink' : 'unlink', false, url || null)
    typed = true
    push()
    look()
}

function format(one) {
    if (one.key === 'link') return askLink()

    frame.value.contentDocument.execCommand(one.command, false, one.value ?? null)
    typed = true
    push()
    look()
}

/** Makes the selected text writable where it stands, with the text as it is kept. */
function begin(id, point = null) {
    const page = frame.value?.contentDocument
    const node = page?.querySelector(`[data-block-id="${CSS.escape(id)}"]`)
    const content = node?.querySelector('.content')

    if (!content || !writable.value || props.selected !== id) return

    stop = new AbortController()
    before = content.innerHTML
    typed = false
    editedEl = content
    content.innerHTML = textOf(text.value)

    page.execCommand('defaultParagraphSeparator', false, 'p')
    content.setAttribute('contenteditable', 'true')
    content.setAttribute('role', 'textbox')
    content.setAttribute('aria-multiline', 'true')
    content.setAttribute('aria-label', props.nameOf(id))
    node.setAttribute('data-builder-editing', t('builder.edit.editing', { place: props.nameOf(id) }))

    const { signal } = stop
    content.addEventListener('input', () => { typed = true; push(); look() }, { signal })
    content.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault()
            end(true)
        } else if ((event.ctrlKey || event.metaKey) && letterOf(event) === 'k') {
            event.preventDefault()
            askLink()
        }
    }, { signal })
    // Only the words of what is pasted, with no page's styles or scripts.
    content.addEventListener('paste', (event) => {
        event.preventDefault()
        page.execCommand('insertText', false, event.clipboardData.getData('text/plain'))
    }, { signal })
    content.addEventListener('drop', (event) => event.preventDefault(), { signal })
    content.addEventListener('blur', () => asking || end(), { signal })
    page.addEventListener('selectionchange', look, { signal })

    editing.value = id
    content.focus()
    place(page, content, point)
    look()
}

/**
 * Ends the writing; the page is drawn again as the site draws it, if anything
 * was typed. Ended with the keyboard, the focus goes back to "Edit text".
 */
function end(back = false) {
    if (!editedEl) return

    const content = editedEl
    const node = content.closest('[data-block-id]')

    stop.abort()

    for (const name of ['contenteditable', 'role', 'aria-multiline', 'aria-label']) {
        content.removeAttribute(name)
    }

    node?.removeAttribute('data-builder-editing')

    if (!typed) {
        content.innerHTML = before
    }

    editedEl = null
    editing.value = null

    if (typed) {
        schedule()
    }

    if (back) {
        nextTick(() => document.querySelector('[data-control="edit-text"]')?.focus())
    }
}

/**
 * Starts following the pointer pressed on a type of the library or on the
 * handle of a block. Nothing happens until it has moved a few pixels, so that
 * a press stays a click. The element pressed keeps the pointer, over the frame
 * and outside it.
 */
function lift(event, what) {
    if (event.button !== 0 || drag || !arranging.value) return

    end()

    const stop = new AbortController()
    const { signal } = stop
    const el = event.currentTarget

    el.setPointerCapture?.(event.pointerId)
    drag = { ...what, el, stop, pointer: event.pointerId, x: event.clientX, y: event.clientY, live: false, target: null, edge: 0, last: null }

    // Both documents are listened to: the pointer is let go over either, and the one it is over gets its events.
    for (const page of [document, frame.value.contentDocument]) {
        page.addEventListener('pointermove', follow, { signal, capture: true })
        page.addEventListener('pointerup', release, { signal, capture: true })
        page.addEventListener('pointercancel', () => cancelDrag(), { signal, capture: true })
        // Caught first, so that the Escape of a drag is not also the editor's.
        page.addEventListener('keydown', cancelOnEscape, { signal, capture: true })
    }
}

function cancelOnEscape(event) {
    if (event.key !== 'Escape') return

    event.preventDefault()
    cancelDrag()
}

/** Starts writing in the selected text, for the editor's Enter; whether it could. */
function write() {
    if (!writable.value || editing.value) return false

    begin(props.selected)

    return true
}

defineExpose({ write })

/** Where an event of the drag is: in the frame's own pixels, and in those of the editor, whichever document it came from. */
function whereIs(event) {
    const box = frame.value.getBoundingClientRect()

    return event.target.ownerDocument === document
        ? { fx: (event.clientX - box.left) / scale.value, fy: (event.clientY - box.top) / scale.value, px: event.clientX, py: event.clientY }
        : { fx: event.clientX, fy: event.clientY, px: box.left + event.clientX * scale.value, py: box.top + event.clientY * scale.value }
}

function follow(event) {
    if (!drag.live) {
        if (Math.hypot(event.clientX - drag.x, event.clientY - drag.y) < 4) return

        startDrag()
    }

    drag.last = event
    aim(whereIs(event))
}

function startDrag() {
    const page = frame.value.contentDocument

    drag.live = true
    drag.ghost = document.createElement('div')
    drag.ghost.setAttribute('aria-hidden', 'true')
    drag.ghost.className = 'pointer-events-none fixed left-0 top-0 z-[60] rounded-md border-2 border-accent bg-surface px-2.5 py-1 text-sm font-medium text-fg shadow-lg'
    drag.ghost.textContent = `✥ ${drag.label}`
    document.body.appendChild(drag.ghost)

    // A page inside a frame takes the pointer from the element that holds it: over the frame, a sheet of the editor's own keeps it.
    if (!drag.inside) {
        const box = frame.value.getBoundingClientRect()

        drag.cover = document.createElement('div')
        drag.cover.setAttribute('aria-hidden', 'true')
        drag.cover.style.cssText = `position:fixed;z-index:55;left:${box.left}px;top:${box.top}px;width:${box.width}px;height:${box.height}px;cursor:grabbing`
        document.body.appendChild(drag.cover)
    }

    page.documentElement.setAttribute('data-builder-dragging', '')
    page.querySelector(`[data-block-id="${CSS.escape(drag.id ?? '')}"]`)?.setAttribute('data-builder-lifted', '')
    dragging.value = t('builder.canvas.dragging', { name: drag.label })
    drag.timer = setInterval(() => {
        if (drag.edge) {
            frame.value.contentWindow.scrollBy(0, drag.edge)
            aim(whereIs(drag.last))
        }
    }, 30)
}

/** The block the pointer is over, or where a column's blocks would take it, and the word to draw there. */
function aim({ fx, fy, px, py }) {
    const page = frame.value.contentDocument
    const view = frame.value.contentWindow
    const hit = page.elementFromPoint(fx, fy)
    let column = hit?.closest('[data-column-id]') ?? null

    // Between the columns of a section: the nearest of them.
    if (!column && hit?.closest('[data-section-id]')) {
        column = [...hit.closest('[data-section-id]').querySelectorAll('[data-column-id]')]
            .map((one) => [one, Math.abs(one.getBoundingClientRect().left + one.getBoundingClientRect().width / 2 - fx)])
            .sort((one, other) => one[1] - other[1])[0]?.[0] ?? null
    }

    drag.ghost.style.transform = `translate(${px + 12}px, ${py + 12}px)`
    drag.edge = fy < 48 ? -14 : fy > view.innerHeight - 48 ? 14 : 0
    page.querySelector('[data-builder-target]')?.removeAttribute('data-builder-target')
    page.querySelector('[data-builder-drop]')?.remove()
    drag.target = null

    const at = column ? layout.locate(props.tree, column.dataset.columnId) : null

    if (!at) return

    // What the column holds in the tree, the block dragged left out; some of it may not be drawn.
    const ids = layout.blocksOf(at.column).map((one) => one.id).filter((id) => id !== drag.id)
    const drawn = [...column.querySelectorAll(':scope > [data-block-id]')]
        .filter((one) => one.dataset.blockId !== drag.id)
        .sort((one, other) => one.getBoundingClientRect().top - other.getBoundingClientRect().top)
    const next = drawn.find((one) => one.getBoundingClientRect().top + one.getBoundingClientRect().height / 2 > fy)
    const index = next ? ids.indexOf(next.dataset.blockId) : drawn.length ? ids.indexOf(drawn[drawn.length - 1].dataset.blockId) + 1 : ids.length
    const full = ids.length >= props.maxBlocks
    const box = column.getBoundingClientRect()
    const line = page.createElement('div')

    line.setAttribute('data-builder-drop', full ? t('builder.column_full') : t('builder.canvas.here'))
    line.toggleAttribute('data-builder-full', full)
    line.style.left = `${box.left}px`
    line.style.width = `${box.width}px`
    line.style.top = `${(next ? next.getBoundingClientRect().top - 8 : drawn.length ? drawn[drawn.length - 1].getBoundingClientRect().bottom + 4 : box.top + 12)}px`
    page.body.appendChild(line)
    column.setAttribute('data-builder-target', '')
    drag.target = { column: column.dataset.columnId, index, full }
}

function release() {
    const done = drag

    stopDrag()

    if (!done.live) return

    spent = true
    setTimeout(() => { spent = false })

    if (!done.target || done.target.full) return

    const where = { column: done.target.column, index: done.target.index }

    if (done.id) {
        emit('move', { id: done.id, ...where })
    } else {
        emit('drop', { type: done.type, ...where })
    }
}

function cancelDrag() {
    if (!drag) return

    const live = drag.live

    stopDrag()
    spent = live
    setTimeout(() => { spent = false })
}

function stopDrag() {
    const page = frame.value?.contentDocument

    drag.stop.abort()
    clearInterval(drag.timer)
    drag.ghost?.remove()
    drag.cover?.remove()

    for (const mark of ['data-builder-dragging', 'data-builder-target', 'data-builder-lifted']) {
        page?.querySelectorAll(`[${mark}]`).forEach((node) => node.removeAttribute(mark))
    }

    page?.querySelector('[data-builder-drop]')?.remove()

    try {
        drag.el.releasePointerCapture?.(drag.pointer)
    } catch {
        // The pointer is already let go.
    }

    drag = null
    dragging.value = ''
}

/** A type of the library: a press that did not drag adds it after what is selected. */
function press(type) {
    if (spent || props.full) return

    emit('add', type)
}

/** Frames the node under the pointer, unless it is the selected one. */
function hover(node) {
    frame.value?.contentDocument?.querySelector('[data-builder-hover]')?.removeAttribute('data-builder-hover')

    const name = node && !node.hasAttribute('data-builder-selected') ? nameOfNode(node) : ''

    if (name) {
        node.setAttribute('data-builder-hover', name)
    }
}

function mark(show) {
    const view = frame.value?.contentWindow
    const page = frame.value?.contentDocument
    if (!view || !page) return

    for (const node of page.querySelectorAll('[data-builder-selected], [data-builder-parent]')) {
        node.removeAttribute('data-builder-selected')
        node.removeAttribute('data-builder-parent')
    }

    page.querySelectorAll('[data-builder-handle]').forEach((node) => node.remove())

    if (!props.selected) return

    const id = CSS.escape(props.selected)
    const node = page.querySelector(`[data-block-id="${id}"], [data-column-id="${id}"], [data-section-id="${id}"]`)
    if (!node) return

    node.removeAttribute('data-builder-hover')
    node.setAttribute('data-builder-selected', t('builder.preview.selected', { place: nameOfNode(node) }))

    // A block is dragged by its handle: a word, for the pointer only; the buttons above are for the keyboard.
    if (arranging.value && node.dataset.blockId !== undefined) {
        const handle = page.createElement('button')

        handle.type = 'button'
        handle.tabIndex = -1
        handle.setAttribute('data-builder-handle', '')
        handle.setAttribute('aria-hidden', 'true')
        handle.textContent = `✥ ${t('builder.canvas.drag')}`
        handle.addEventListener('pointerdown', (event) => {
            event.preventDefault()
            event.stopPropagation()
            lift(event, { id: props.selected, label: props.nameOf(props.selected), inside: true })
        })
        node.appendChild(handle)
    }

    const section = node.dataset.sectionId === undefined ? node.closest('[data-section-id]') : null
    section?.setAttribute('data-builder-parent', nameOfNode(section))

    // The frame scrolls, not the editor around it.
    const place = node.getBoundingClientRect()

    if (show && (place.top < 0 || place.top > view.innerHeight - 60)) {
        view.scrollBy(0, place.top - 40)
    }
}

function loaded() {
    const page = frame.value?.contentDocument
    if (!page || !html.value) return

    // The page the writing and the drag were in is gone.
    cancelDrag()
    stop?.abort()
    editedEl = null
    editing.value = null

    const style = page.createElement('style')
    style.textContent = MARKS
    page.head.appendChild(style)

    page.addEventListener('click', picked, true)
    page.addEventListener('auxclick', picked, true)
    page.addEventListener('mouseover', (event) => hover(event.target.closest?.(NODES) ?? null))
    page.addEventListener('mouseout', (event) => event.relatedTarget || hover(null))
    page.addEventListener('submit', (event) => event.preventDefault(), true)
    // Keys pressed in the page stay in its document: the editor is told of them.
    page.addEventListener('keydown', (event) => emit('key', event))

    frame.value.contentWindow.scrollTo(0, scrolled)
    emit('drawn', [...page.querySelectorAll('[data-block-id]')].map((node) => node.dataset.blockId))
    mark(false)
    state.value = 'ready'
}

// What is typed changes the tree, and the frame keeps what it shows meanwhile.
watch(() => [JSON.stringify(props.tree ?? null), props.language], () => {
    if (own) return

    end()
    schedule()
})
watch(() => props.selected, (id) => {
    if (editing.value && id !== editing.value) end()

    mark(true)
})

onMounted(() => {
    observer = new ResizeObserver(([entry]) => { width.value = entry.contentRect.width || PAGES.desktop })
    observer.observe(box.value)
    draw()
})

onBeforeUnmount(() => {
    cancelDrag()
    stop?.abort()
    clearTimeout(timer)
    request?.abort()
    request = null
    observer?.disconnect()
})
</script>

<template>
    <section :aria-label="t('builder.preview.title')" :aria-busy="state === 'loading' ? 'true' : 'false'" dusk="builder-preview" :data-state="state">
        <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-sm font-semibold text-fg max-lg:sr-only">{{ t('builder.preview.title') }}</h2>
            <p class="text-sm text-muted" role="status">
                <template v-if="dragging">{{ dragging }}</template>
                <template v-else-if="state === 'loading'">⟳ {{ t('builder.preview.updating') }}</template>
                <template v-else-if="editing">{{ t('builder.edit.hint') }}</template>
                <template v-else-if="state === 'ready' && picturing">{{ t('builder.image.hint') }}</template>
                <template v-else-if="state === 'ready'">{{ canvas && editable ? t('builder.edit.pointer') : t('builder.preview.hint') }}</template>
            </p>
        </div>

        <div v-if="arranging && types.length" class="mb-2 max-lg:hidden" dusk="canvas-library-bar">
            <button type="button" :class="SMALL_BUTTON" :aria-expanded="shelf ? 'true' : 'false'" aria-controls="canvas-library" dusk="canvas-library-toggle" @click="shelf = !shelf">
                <span aria-hidden="true">{{ shelf ? '▾' : '▸' }}</span> {{ t('builder.canvas.library') }}
            </button>
            <div v-if="shelf" id="canvas-library" class="mt-2 rounded-md border border-field bg-surface p-3" dusk="canvas-library">
                <p class="text-sm text-muted">{{ t('builder.canvas.library_hint') }}</p>
                <ul class="mt-2 flex flex-wrap gap-2">
                    <li v-for="type in types" :key="type.type">
                        <button
                            type="button"
                            class="inline-flex cursor-grab touch-none items-center gap-1.5 rounded-md border border-field bg-surface px-2.5 py-1.5 text-sm font-medium text-fg hover:bg-hover focus:outline-none focus:ring-2 focus:ring-focus"
                            :class="full ? 'opacity-50' : ''"
                            :aria-disabled="full ? 'true' : null"
                            :aria-label="t('builder.add_type', { type: type.label })"
                            :dusk="`canvas-add-${type.type}`"
                            @pointerdown="lift($event, { type: type.type, label: type.label, inside: false })"
                            @click="press(type.type)"
                        >
                            <span aria-hidden="true">+</span> {{ type.label }}
                        </button>
                    </li>
                </ul>
                <p v-if="full" class="mt-2 text-sm text-fg" dusk="canvas-library-full">ⓘ {{ t('builder.column_full') }}</p>
            </div>
        </div>

        <div v-if="block" class="mb-2 flex flex-wrap items-end gap-x-3 gap-y-2" dusk="builder-block-bar">
            <div role="group" class="flex gap-1" :aria-label="t('builder.canvas.arrange')" dusk="builder-block-move">
                <button type="button" :class="SMALL_BUTTON" :disabled="block.first" :data-control="`up:${selected}`" dusk="block-up" @click="emit('step', { id: selected, by: -1 })">
                    <span aria-hidden="true">↑</span> {{ t('fields.layout.move_up') }}
                </button>
                <button type="button" :class="SMALL_BUTTON" :disabled="block.last" :data-control="`down:${selected}`" dusk="block-down" @click="emit('step', { id: selected, by: 1 })">
                    <span aria-hidden="true">↓</span> {{ t('fields.layout.move_down') }}
                </button>
            </div>

            <div v-if="writable || embedded" class="flex flex-wrap items-center gap-2" dusk="builder-text-bar">
                <template v-if="editing">
                    <div role="toolbar" class="flex flex-wrap gap-1" :aria-label="t('builder.edit.toolbar')" dusk="builder-text-toolbar">
                        <button
                            v-for="one in FORMATS"
                            :key="one.key"
                            type="button"
                            class="inline-flex items-center gap-1 rounded-md border-2 px-2.5 py-1 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-focus"
                            :class="one.is(active) ? 'border-accent bg-accent-soft text-accent-soft-fg' : 'border-field bg-surface text-fg hover:bg-hover'"
                            :aria-pressed="one.is(active) ? 'true' : 'false'"
                            :dusk="`text-${one.key}`"
                            @mousedown.prevent
                            @click="format(one)"
                        >
                            <span aria-hidden="true" class="font-bold">{{ one.mark }}</span>
                            {{ t(`builder.edit.${one.key}`) }}
                            <span v-if="one.is(active)" aria-hidden="true">✓</span>
                        </button>
                    </div>
                    <button type="button" :class="SMALL_BUTTON" dusk="text-done" @mousedown.prevent @click="end(true)">
                        <span aria-hidden="true">✓</span> {{ t('builder.edit.done') }}
                    </button>
                </template>
                <button v-else-if="writable" type="button" :class="SMALL_BUTTON" data-control="edit-text" dusk="text-edit" @click="begin(selected)">
                    <span aria-hidden="true">✎</span> {{ t('builder.edit.start') }}
                </button>
                <p v-else class="text-sm text-muted" dusk="text-embedded">ⓘ {{ t('builder.edit.embedded') }}</p>
            </div>

            <div v-if="picturing" class="flex flex-1 flex-wrap items-end gap-3" role="group" :aria-label="t('builder.image.toolbar')" dusk="builder-image-bar">
                <button type="button" :class="SMALL_BUTTON" data-control="change-image" dusk="image-change" @click="library = true">
                    <span aria-hidden="true">▣</span> {{ t(picture.settings?.image ? 'builder.image.change' : 'builder.image.choose') }}
                </button>
                <label class="flex min-w-[12rem] flex-1 flex-col text-sm font-medium text-fg">
                    {{ t('builder.image.alt') }}
                    <input type="text" maxlength="255" class="mt-1 rounded-md border border-field bg-surface px-2.5 py-1.5 font-normal text-fg focus:outline-none focus:ring-2 focus:ring-focus" dusk="image-alt" :value="said('alt')" @input="say('alt', $event.target.value)">
                </label>
                <label class="flex min-w-[12rem] flex-1 flex-col text-sm font-medium text-fg">
                    {{ t('builder.image.caption') }}
                    <input type="text" maxlength="255" class="mt-1 rounded-md border border-field bg-surface px-2.5 py-1.5 font-normal text-fg focus:outline-none focus:ring-2 focus:ring-focus" dusk="image-caption" :value="said('caption')" @input="say('caption', $event.target.value)">
                </label>
                <p v-if="!picture.settings?.image" class="basis-full text-sm text-muted" dusk="image-empty">ⓘ {{ t('builder.image.empty') }}</p>
            </div>
        </div>

        <p v-if="state === 'failed'" role="alert" class="mb-2 rounded-md border-2 border-danger bg-danger-soft px-3 py-2 text-sm font-medium text-danger-soft-fg" dusk="builder-preview-error">⚠ {{ error }}</p>

        <div ref="box" class="relative overflow-hidden rounded-md border border-field bg-surface" :class="canvas ? 'h-[calc(100vh-13rem)] min-h-[28rem]' : 'h-[75vh]'">
            <iframe
                ref="frame"
                :srcdoc="html"
                :style="size"
                :title="t('builder.preview.title')"
                sandbox="allow-same-origin allow-scripts"
                class="absolute top-0 origin-top-left border-0"
                :class="screen === 'desktop' ? '' : 'ring-1 ring-field'"
                dusk="builder-frame"
                :data-screen="screen"
                @load="loaded"
            />
        </div>

        <FileManager :show="library" type="image" @select="choose" @close="closeLibrary" />
    </section>
</template>
