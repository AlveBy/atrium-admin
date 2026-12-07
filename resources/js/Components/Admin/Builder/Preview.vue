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
 *
 * A picture is changed where it stands too: a click on the picture that is
 * selected, or "Change image", opens the library of files, and the file taken
 * from it takes the place of the picture. Its description and caption are
 * written in a bar above the page, in the language shown.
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
})

const emit = defineEmits(['select', 'drawn', 'edit'])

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
        bold: page.queryCommandState('bold'),
        italic: page.queryCommandState('italic'),
        block: String(page.queryCommandValue('formatBlock')).toLowerCase(),
        list: page.queryCommandState('insertUnorderedList'),
        numbered: page.queryCommandState('insertOrderedList'),
    }
}

function format(one) {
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
    content.addEventListener('input', () => { typed = true; push() }, { signal })
    content.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault()
            end(true)
        }
    }, { signal })
    // Only the words of what is pasted, with no page's styles or scripts.
    content.addEventListener('paste', (event) => {
        event.preventDefault()
        page.execCommand('insertText', false, event.clipboardData.getData('text/plain'))
    }, { signal })
    content.addEventListener('drop', (event) => event.preventDefault(), { signal })
    content.addEventListener('blur', () => end(), { signal })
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

    if (!props.selected) return

    const id = CSS.escape(props.selected)
    const node = page.querySelector(`[data-block-id="${id}"], [data-column-id="${id}"], [data-section-id="${id}"]`)
    if (!node) return

    node.removeAttribute('data-builder-hover')
    node.setAttribute('data-builder-selected', t('builder.preview.selected', { place: nameOfNode(node) }))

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

    // The page the writing was in is gone.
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
            <h2 class="text-sm font-semibold text-fg">{{ t('builder.preview.title') }}</h2>
            <p class="text-sm text-muted" role="status">
                <template v-if="state === 'loading'">⟳ {{ t('builder.preview.updating') }}</template>
                <template v-else-if="editing">{{ t('builder.edit.hint') }}</template>
                <template v-else-if="state === 'ready' && picturing">{{ t('builder.image.hint') }}</template>
                <template v-else-if="state === 'ready'">{{ canvas && editable ? t('builder.edit.pointer') : t('builder.preview.hint') }}</template>
            </p>
        </div>

        <div v-if="writable || embedded" class="mb-2 flex flex-wrap items-center gap-2" dusk="builder-text-bar">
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

        <div v-if="picturing" class="mb-2 flex flex-wrap items-end gap-3" role="group" :aria-label="t('builder.image.toolbar')" dusk="builder-image-bar">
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
