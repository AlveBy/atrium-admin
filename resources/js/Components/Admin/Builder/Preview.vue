<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import FileManager from '../FileManager.vue'
import { SMALL_BUTTON } from './classes'
import * as layout from '../../../Support/layoutTree'
import { MARKS, NODES, placeName, useFrame } from '../../../Support/canvas/frame'
import { useDrag } from '../../../Support/canvas/drag'
import { FORMATS, cleaned, place } from '../../../Support/canvas/text'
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
    // Whether the form of a form block has changes not published, by its address; and whether they are being published.
    pending: { type: Object, default: () => ({}) },
    publishing: { type: Boolean, default: false },
})

const emit = defineEmits(['select', 'drawn', 'edit', 'add', 'drop', 'move', 'step', 'key', 'open', 'publish'])

// How much of a section's heading its name takes.
const HEADING = 40
const { box, frame, html, state, error, scale, size, wide, schedule, restore } = useFrame({
    url: () => props.url,
    body: () => ({ tree: props.tree ?? null, language: props.language }),
    screen: () => props.screen,
})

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
// Whether the shelf of block types is open.
const shelf = ref(false)

const isObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value)
const fallback = computed(() => (usePage().props.contentLocales || []).find((language) => language.default)?.code)
// The block selected, if it is a text.
const text = computed(() => {
    const at = layout.locate(props.tree, props.selected)

    return at?.kind === 'block' && at.node.type === 'text' ? at.node : null
})

// Where the selected block opens another editor: a form block, the editor of its form; and what the page does not show of it.
const opening = computed(() => {
    const at = layout.locate(props.tree, props.selected)

    if (at?.kind !== 'block') return null

    const opens = props.types.find((item) => item.type === at.node.type)?.opens ?? {}

    for (const [setting, targets] of Object.entries(opens)) {
        const target = targets[String(at.node.settings?.[setting] ?? '')]

        if (target) return target
    }

    return null
})

/**
 * The editor to open, with how wide the page draws what it edits in the selected block, so
 * that it is drawn as wide there: a page may have the same form at several places.
 */
function onPage(target) {
    const node = target.element && frame.value?.contentDocument?.querySelector(`[data-block-id="${CSS.escape(props.selected)}"] ${target.element}`)

    if (!node) return target

    // A form that opens in a window is not on the page until then: it is measured open, and closed again at once.
    const closed = node.closest('dialog:not([open])')

    closed?.setAttribute('open', '')

    const width = node.getBoundingClientRect().width

    closed?.removeAttribute('open')

    return width ? { ...target, page: { width, viewport: wide.value } } : target
}

// Whether the form of that block has changes kept as a draft: what the editor over the page last said, else what the server did.
const unpublished = computed(() => props.pending[opening.value?.url] ?? opening.value?.pending ?? false)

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
// The drag of a type of the library or of a block's handle: where it lands is said by aim(), what is done by drop().
const { dragging, lift, cancel: cancelDrag, spent } = useDrag({
    frame,
    scale,
    enabled: () => arranging.value,
    before: () => end(),
    aim,
    drop,
    lifted: (page, id) => page.querySelector(`[data-block-id="${CSS.escape(id ?? '')}"]`),
})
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
    if (spent() || event.target.closest?.('[data-builder-handle]')) return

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

/** Starts writing in the selected text, for the editor's Enter; whether it could. */
function write() {
    // Not on a page about to be replaced: what is typed there would go with it.
    if (!writable.value || editing.value || state.value === 'loading') return false

    begin(props.selected)

    return true
}

defineExpose({ write, redraw: schedule })

/** The block the pointer is over, or where a column's blocks would take it, and the word to draw there. */
function aim({ fx, fy }, drag) {
    const page = frame.value.contentDocument
    const hit = page.elementFromPoint(fx, fy)
    let column = hit?.closest('[data-column-id]') ?? null

    // Between the columns of a section: the nearest of them.
    if (!column && hit?.closest('[data-section-id]')) {
        column = [...hit.closest('[data-section-id]').querySelectorAll('[data-column-id]')]
            .map((one) => [one, Math.abs(one.getBoundingClientRect().left + one.getBoundingClientRect().width / 2 - fx)])
            .sort((one, other) => one[1] - other[1])[0]?.[0] ?? null
    }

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

/** The pointer let go: a block moves, a type of the library is added, where there is room. */
function drop(done) {
    if (!done.target || done.target.full) return

    const where = { column: done.target.column, index: done.target.index }

    if (done.id) {
        emit('move', { id: done.id, ...where })
    } else {
        emit('drop', { type: done.type, ...where })
    }
}

/** A type of the library: a press that did not drag adds it after what is selected. */
function press(type) {
    if (spent() || props.full) return

    emit('add', type)
}

/** Frames the node under the pointer, unless it is the selected one. */
function hover(node) {
    const before = frame.value?.contentDocument?.querySelector('[data-builder-hover]')

    before?.removeAttribute('data-builder-hover')
    if (before && !before.hasAttribute('data-builder-selected') && !before.hasAttribute('data-builder-parent')) before.removeAttribute('data-builder-place')

    const name = node && !node.hasAttribute('data-builder-selected') ? nameOfNode(node) : ''

    if (name) {
        node.setAttribute('data-builder-hover', name)
        placeName(node)
    }
}

function mark(show) {
    const view = frame.value?.contentWindow
    const page = frame.value?.contentDocument
    if (!view || !page) return

    for (const node of page.querySelectorAll('[data-builder-selected], [data-builder-parent]')) {
        node.removeAttribute('data-builder-selected')
        node.removeAttribute('data-builder-parent')
        node.removeAttribute('data-builder-place')
        node.removeAttribute('data-builder-handled')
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
        // The name of what is selected is the handle: one chip, which says what it is and moves it.
        const selected = node.getAttribute('data-builder-selected')

        handle.title = t('builder.canvas.drag')
        handle.setAttribute('aria-label', `${t('builder.canvas.drag')}: ${selected}`)
        handle.textContent = `✥ ${selected}`
        node.setAttribute('data-builder-handled', '')
        handle.addEventListener('pointerdown', (event) => {
            event.preventDefault()
            event.stopPropagation()
            lift(event, { id: props.selected, label: props.nameOf(props.selected), inside: true })
        })
        node.appendChild(handle)
    }

    const section = node.dataset.sectionId === undefined ? node.closest('[data-section-id]') : null
    section?.setAttribute('data-builder-parent', nameOfNode(section))

    // The names stand where they hide no word, the handle that is a block's name included.
    placeName(node)
    if (section) placeName(section)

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

    restore()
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

onBeforeUnmount(() => {
    cancelDrag()
    stop?.abort()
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

            <div v-if="opening" class="flex flex-wrap items-center gap-2" dusk="builder-opens">
                <button type="button" :class="SMALL_BUTTON" data-control="opens" dusk="block-opens" @click="emit('open', onPage(opening))">
                    <span aria-hidden="true">✎</span> {{ opening.label }}
                </button>
                <p v-if="opening.notice" class="text-sm font-medium text-fg" dusk="block-opens-notice">⚠ {{ opening.notice }}</p>
                <template v-if="unpublished">
                    <p class="text-sm font-medium text-fg" dusk="block-opens-pending">⚠ {{ t('builder.form.pending') }}</p>
                    <button type="button" :class="SMALL_BUTTON" :disabled="publishing" data-control="opens-publish" dusk="block-opens-publish" @click="emit('publish', onPage(opening))">
                        <span aria-hidden="true">{{ publishing ? '⟳' : '✓' }}</span> {{ t('builder.form.publish_pending') }}
                    </button>
                </template>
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
