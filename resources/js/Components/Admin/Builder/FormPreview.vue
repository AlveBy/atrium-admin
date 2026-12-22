<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { MARKS, useFrame } from '../../../Support/canvas/frame'
import { t } from '@atrium/Support/i18n'

/*
 * The form as visitors see it: the server draws it with the theme of the site
 * from the form being edited, and a frame shows the result, without the
 * header and the footer of the site, as wide as the form is on the site (a
 * phone's width on a phone) and not scaled. A field, the button or the message
 * after sending is picked with a click (its name shows inside its frame), and
 * the words of the form are written where they stand: the label, the hint, the
 * choices of radio buttons, the text of the button and the message. What is
 * typed goes into the form at once, in the language shown, and the frame is
 * not drawn again until the writing ends, so that the caret stays.
 *
 * The form is shown, not sent: its buttons do nothing here, and the scripts of
 * the page do not run (the server forbids them).
 */
const props = defineProps({
    url: { type: String, required: true },
    // The form being edited: { builder, button_label, success_message }.
    tree: { type: Object, default: null },
    language: { type: String, required: true },
    // The mark of the field selected.
    selected: { type: String, default: null },
    // The part of the form selected instead: button_label or success_message.
    part: { type: String, default: null },
    // The name of a field by its mark: "Field 2 · Name".
    nameOf: { type: Function, required: true },
    // Whether what is typed may be kept: not for a record that is only read.
    editable: { type: Boolean, default: false },
})

const emit = defineEmits(['select', 'part', 'text', 'key'])

// What is written in place, and the field and the setting it belongs to.
const WORDS = '[data-edit], [data-edit-form]'
const FIELDS = '[data-field-id]'
const SAID = {
    label: 'builder.form.words.label',
    hint: 'builder.form.words.hint',
    option: 'builder.form.words.option',
    button_label: 'builder.form.words.button',
    success_message: 'builder.form.words.message',
}

// The form's own marks: the frame of a field, and a word written where it stands.
// The site's header and footer mean nothing here and are left out. Each field has a band of its
// own above it, where its name stands, so that the name covers no word of the form.
const EXTRA = `
${MARKS}
body > header, body > footer, body > .skip, .site-header, .site-footer, .skip { display: none !important; }
[data-builder-editing] { position: relative; }
form.atrium-form { row-gap: 0.5rem; }
form.atrium-form > .atrium-form__field { padding: 1.5rem 8px 6px; margin: 0 -8px -6px; }
form.atrium-form > button[type="submit"] { margin-top: 1.75rem; }
button[data-builder-selected]::before, button[data-builder-editing]::before { bottom: calc(100% + 4px); }
[data-field-id][data-builder-hover]::before, [data-field-id][data-builder-selected]::before, [data-field-id][data-builder-editing]::before { top: 2px; bottom: auto; left: 4px; }
[data-edit-form="success_message"] { order: 1; margin-top: 0.5rem; padding: 0.5rem 0.75rem; border: 1px dashed var(--control, #3F4652); border-radius: 6px; font-weight: normal; }
[data-edit-form="success_message"]::before { content: attr(data-edit-caption); display: block; margin-bottom: 0.25rem; font: 600 12px/16px Inter, system-ui, sans-serif; color: var(--muted, #3F4652); }
[data-edit-form="success_message"][data-builder-selected]::before, [data-edit-form="success_message"][data-builder-editing]::before { position: static; display: inline-block; margin: 0 0 0.5rem; }
[data-edit-form="success_message"][data-builder-selected]::before { content: "\\2713  " attr(data-builder-selected); background: #3046C5; color: #ffffff; box-shadow: none; }
[data-edit-form="success_message"][data-builder-editing]::before { content: "\\270E  " attr(data-builder-editing); }
[data-edit], [data-edit-form] { cursor: text; }
.atrium-form > button[type="submit"] { cursor: pointer; }
[data-edit="hint"]:empty { display: none; }
[data-builder-selected] [data-edit="hint"]:empty { display: block; min-height: 1.25em; }
[data-builder-selected] [data-edit="hint"]:empty::before { content: attr(data-edit-empty); color: var(--muted, #3F4652); font-style: italic; }
[data-edit][contenteditable="true"], [data-edit-form][contenteditable="true"] { text-decoration: none; }
@media (hover: hover) {
[data-builder-selected] [data-edit]:hover, [data-edit-form]:hover { text-decoration: underline dotted; text-underline-offset: 3px; }
[data-edit-form="success_message"]:hover, .atrium-form > button[type="submit"]:hover { outline: 2px dashed #3046C5; outline-offset: 2px; }
}
`

// The form is read at its own size: as wide as the room allows, from a phone's width to the form's own on the site.
const { box, frame, html, state, error, size, wide, schedule, restoreScroll } = useFrame({
    url: () => props.url,
    body: () => ({ tree: props.tree ?? null, language: props.language }),
    fit: { min: 320, max: 720 },
})
const screen = computed(() => (wide.value < 600 ? 'phone' : 'desktop'))
// A touch has no pointer to hover with: the frames of what is under it would stay where it last touched.
const touch = window.matchMedia('(hover: none)')

// The word being written, the element holding it and what the frame held of it.
const editing = ref(null)
let element = null
let before = ''
let typed = false
let own = false
let stop = null

const idOf = (node) => node.dataset.fieldId

/** The element a part of the form is selected and framed by: the button around its text, the message itself. */
const partNode = (page, name) => {
    const word = page.querySelector(`[data-edit-form="${name}"]`)

    return name === 'button_label' ? word?.closest('button') ?? word : word
}
/** The part of the form a node belongs to, or null. */
const partOf = (node) => (node.closest?.('[data-edit-form="success_message"]') ? 'success_message' : node.closest?.('button[type="submit"]') ? 'button_label' : null)

/** Where a word belongs: the field mark and the setting, or the form's own setting. */
function placeOf(node) {
    const field = node.closest(FIELDS)

    return node.dataset.editForm !== undefined
        ? { mark: null, name: node.dataset.editForm, index: null }
        : { mark: field ? idOf(field) : null, name: node.dataset.edit, index: node.dataset.index === undefined ? null : Number(node.dataset.index) }
}

function push() {
    own = true
    emit('text', { ...placeOf(element), value: element.textContent.replace(/\s+/g, ' ').trim() })
    nextTick(() => { own = false })
}

/** Makes a word writable where it stands; false where it cannot be. */
function begin(node, point = null) {
    const page = frame.value?.contentDocument

    if (!page || !props.editable || !node) return false

    end()

    const place = placeOf(node)
    const owner = place.mark === null ? partNode(page, place.name) : node.closest(FIELDS)

    stop = new AbortController()
    element = node
    before = node.textContent
    typed = false
    node.setAttribute('contenteditable', 'true')
    node.setAttribute('role', 'textbox')
    node.setAttribute('aria-label', t(SAID[place.name] ?? SAID.label))
    owner.setAttribute('data-builder-editing', t('builder.edit.editing', { place: t(SAID[place.name]) }))

    const { signal } = stop
    node.addEventListener('input', () => { typed = true; push() }, { signal })
    node.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' || (event.key === 'Enter' && !event.shiftKey)) {
            event.preventDefault()
            event.stopPropagation()
            end(true)
        }
    }, { signal })
    // Only the words of what is pasted, in one line.
    node.addEventListener('paste', (event) => {
        event.preventDefault()
        page.execCommand('insertText', false, event.clipboardData.getData('text/plain').replace(/\s+/g, ' '))
    }, { signal })
    node.addEventListener('drop', (event) => event.preventDefault(), { signal })
    node.addEventListener('blur', () => end(), { signal })

    editing.value = place.name
    node.focus()

    // The caret goes where the pointer was, else to the end.
    const range = (point && page.caretRangeFromPoint?.(point.x, point.y)) || null
    const selection = page.getSelection()

    selection.removeAllRanges()

    if (range && node.contains(range.startContainer)) {
        selection.addRange(range)
    } else {
        const end = page.createRange()
        end.selectNodeContents(node)
        end.collapse(false)
        selection.addRange(end)
    }

    return true
}

/** Ends the writing; the page is drawn again as the site draws it, if anything was typed. */
function end(back = false) {
    if (!element) return

    const node = element
    const owner = node.closest(FIELDS) ?? partNode(node.ownerDocument, node.dataset.editForm)

    stop.abort()

    for (const name of ['contenteditable', 'role', 'aria-label']) {
        node.removeAttribute(name)
    }

    owner.removeAttribute('data-builder-editing')

    if (!typed) {
        node.textContent = before
    }

    element = null
    editing.value = null

    if (typed) {
        schedule()
    }

    if (back) {
        nextTick(() => document.querySelector('[data-control="edit-text"]')?.focus())
    }
}

/** Starts writing the label of the selected field, for the editor's Enter; whether it could. */
function write() {
    const page = frame.value?.contentDocument

    if (!page || editing.value) return false

    if (props.part) return begin(page.querySelector(`[data-edit-form="${props.part}"]`))

    const field = props.selected && page.querySelector(`[data-field-id="${CSS.escape(props.selected)}"]`)

    return Boolean(field) && begin(field.querySelector('[data-edit="label"]'))
}

defineExpose({ write })

function picked(event) {
    // The caret goes where the writing was clicked.
    if (element?.contains(event.target)) return

    event.preventDefault()
    event.stopPropagation()

    const word = event.target.closest?.(WORDS)
    const field = event.target.closest?.(FIELDS)
    const part = partOf(event.target)

    end()

    if (event.type !== 'click') return

    // The button and the message are picked first, and written when they are the one picked.
    if (part) {
        if (props.part === part) {
            begin(frame.value.contentDocument.querySelector(`[data-edit-form="${part}"]`), { x: event.clientX, y: event.clientY })
        } else {
            emit('part', part)
        }
        return
    }

    // A word of the selected field is written; any other click picks a field.
    if (word && idOf(field) === props.selected) {
        begin(word, { x: event.clientX, y: event.clientY })
        return
    }

    emit('select', field ? idOf(field) : null)
}

/** Frames the field under the pointer, unless it is the selected one. */
function hover(node) {
    frame.value?.contentDocument?.querySelector('[data-builder-hover]')?.removeAttribute('data-builder-hover')

    const name = node && !node.hasAttribute('data-builder-selected') ? props.nameOf(idOf(node)) : ''

    if (name) {
        node.setAttribute('data-builder-hover', name)
    }
}

function mark(show) {
    const view = frame.value?.contentWindow
    const page = frame.value?.contentDocument

    if (!view || !page) return

    page.querySelectorAll('[data-builder-selected]').forEach((node) => node.removeAttribute('data-builder-selected'))

    if (!props.selected && !props.part) return

    const node = props.part ? partNode(page, props.part) : page.querySelector(`[data-field-id="${CSS.escape(props.selected)}"]`)

    if (!node) return

    node.removeAttribute('data-builder-hover')
    node.setAttribute('data-builder-selected', t('builder.preview.selected', { place: props.part ? t(SAID[props.part]) : props.nameOf(props.selected) }))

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
    element = null
    editing.value = null

    const style = page.createElement('style')

    style.textContent = EXTRA
    page.head.appendChild(style)

    // The message after sending stands at the end of the form, with its name: the visitor sees it only after sending.
    page.querySelectorAll('[data-edit-form="success_message"]').forEach((node) => node.setAttribute('data-edit-caption', `✓ ${t('builder.form.words.message')}`))
    // What an empty hint says when its field is selected.
    page.querySelectorAll('[data-edit="hint"]').forEach((node) => node.setAttribute('data-edit-empty', `✎ ${t('builder.form.add_hint')}`))
    page.addEventListener('click', picked, true)
    page.addEventListener('auxclick', picked, true)
    page.addEventListener('mouseover', (event) => touch.matches || hover(event.target.closest?.(FIELDS) ?? null))
    page.addEventListener('mouseout', (event) => event.relatedTarget || hover(null))
    page.addEventListener('submit', (event) => event.preventDefault(), true)
    // Keys pressed in the page stay in its document: the editor is told of them.
    page.addEventListener('keydown', (event) => emit('key', event))

    restoreScroll()
    mark(false)
    state.value = 'ready'
}

// What is typed changes the form, and the frame keeps what it shows meanwhile.
watch(() => [JSON.stringify(props.tree ?? null), props.language], () => {
    if (own) return

    end()
    schedule()
})
watch(() => [props.selected, props.part], ([id, part]) => {
    // Writing ends when something else is picked: another field, or another part of the form.
    if (element && (element.dataset.editForm === undefined ? element.closest(FIELDS)?.dataset.fieldId !== id : element.dataset.editForm !== part)) end()

    mark(true)
})

const writing = computed(() => editing.value !== null)

onBeforeUnmount(() => {
    stop?.abort()
})
</script>

<template>
    <section :aria-label="t('builder.preview.title')" :aria-busy="state === 'loading' ? 'true' : 'false'" dusk="builder-preview" :data-state="state">
        <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-sm font-semibold text-fg max-lg:sr-only">{{ t('builder.preview.title') }}</h2>
            <p class="text-sm text-muted" role="status">
                <template v-if="state === 'loading'">⟳ {{ t('builder.preview.updating') }}</template>
                <template v-else-if="writing">{{ t('builder.form.writing') }}</template>
                <template v-else-if="state === 'ready'">{{ editable ? t('builder.form.pointer') : t('builder.preview.hint') }}</template>
            </p>
        </div>

        <p v-if="state === 'failed'" role="alert" class="mb-2 rounded-md border-2 border-danger bg-danger-soft px-3 py-2 text-sm font-medium text-danger-soft-fg" dusk="builder-preview-error">⚠ {{ error }}</p>

        <div ref="box" class="relative h-[calc(100vh-15rem)] min-h-[28rem] overflow-hidden rounded-md border border-field bg-surface">
            <iframe
                ref="frame"
                :srcdoc="html"
                :style="size"
                :title="t('builder.preview.title')"
                sandbox="allow-same-origin allow-scripts"
                class="absolute top-0 origin-top-left border-0"
                dusk="builder-frame"
                :data-screen="screen"
                @load="loaded"
            />
        </div>
    </section>
</template>
