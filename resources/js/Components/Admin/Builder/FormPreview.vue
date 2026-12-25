<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { MARKS, useFrame } from '../../../Support/canvas/frame'
import { useDrag } from '../../../Support/canvas/drag'
import { filled, groupsOf, moved, without } from '../../../Support/choices'
import { t } from '@atrium/Support/i18n'

/*
 * The form as visitors see it: the server draws it with the theme of the site
 * from the form being edited, and a frame shows the result, without the
 * header and the footer of the site, as wide as the form is on the site (a
 * phone's width on a phone) and not scaled. Over a page, the form is as wide
 * as that page draws it (`page`), and wraps as the visitor of the page sees it. A field, the button or the message
 * after sending is picked with a click (its name shows inside its frame), and
 * the words of the form are written where they stand: the label, the hint, the
 * choices of radio buttons, the text of the button and the message. What is
 * typed goes into the form at once, in the language shown, and the frame is
 * not drawn again until the writing ends, so that the caret stays.
 *
 * What is selected is also laid out here: a field is dragged by its handle to
 * another place of the form, and by the grip on its right edge to the width of
 * so many columns of the form's grid; a "+" before each field (and one at the
 * end) tells the editor where the next field is to go. The pointer is followed
 * by the code the page editor drags with (Support/canvas/drag.js).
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
    // Where the next field is to go (before the field of that number; the number of fields: at the end), or null.
    inserting: { type: Number, default: null },
    // The columns of the form's grid.
    columns: { type: Number, default: 12 },
    // The screen the form is shown on: the room there is (desktop), or a phone's width.
    device: { type: String, default: 'desktop' },
    // The choices of the selected list: `{ mark, lines }` where they are typed, `{ mark, from }` (words) where they are taken from elsewhere.
    choices: { type: Object, default: null },
    // How wide the page the editor was opened from draws the form, `{ width, viewport }`, or null.
    page: { type: Object, default: null },
    // A sheet of the phone's bar covers the lower half of the screen: the form is kept above it.
    lowered: { type: Boolean, default: false },
})

const emit = defineEmits(['select', 'part', 'text', 'key', 'insert', 'move', 'width', 'choices'])

// What is written in place, and the field and the setting it belongs to.
const WORDS = '[data-edit], [data-edit-form]'
const FIELDS = '[data-field-id]'
const SAID = {
    label: 'builder.form.words.label',
    hint: 'builder.form.words.hint',
    placeholder: 'builder.form.words.placeholder',
    option: 'builder.form.words.option',
    button_label: 'builder.form.words.button',
    success_message: 'builder.form.words.message',
}

// The form's own marks: the frame of a field, and a word written where it stands.
// The site's header and footer mean nothing here and are left out. Each field has a band of its
// own above it, where its name stands, so that the name covers no word of the form, and selecting
// moves nothing. On the selected field that name is the handle to drag it by.
const EXTRA = `
${MARKS}
body > header, body > footer, body > .skip, .site-header, .site-footer, .skip { display: none !important; }
[data-builder-editing] { position: relative; }
form.atrium-form { row-gap: 0.5rem; }
form.atrium-form > .atrium-form__field { padding: 1.5rem 8px 6px; margin: 0 -8px -6px; }
form.atrium-form button[data-builder-handle] { position: absolute; top: 2px; bottom: auto; left: 4px; z-index: 2147483647; box-sizing: border-box; max-width: calc(100% - 44px); justify-self: auto; margin: 0; padding: 2px 8px; overflow: hidden; text-overflow: ellipsis; border: 0; border-radius: 6px; background: #3046C5; color: #ffffff; box-shadow: 0 0 0 2px #ffffff; font: 600 12px/16px Inter, system-ui, sans-serif; white-space: nowrap; cursor: grab; touch-action: none; }
form.atrium-form > [data-field-id][data-builder-selected]:has(> [data-builder-handle]):not(:has([data-builder-editing]))::before { display: none; }
form.atrium-form > [data-field-id]:has([data-builder-editing]) > button[data-builder-handle] { display: none; }
form.atrium-form > .atrium-form__field + :not(.atrium-form__field), form.atrium-form > button[type="submit"] { margin-top: 2.75rem; }
button[data-builder-selected]::before, button[data-builder-editing]::before { bottom: calc(100% + 4px); }
[data-field-id][data-builder-hover]::before, [data-field-id][data-builder-selected]::before, [data-field-id][data-builder-editing]::before { top: 2px; bottom: auto; left: 4px; }
[data-edit-form="success_message"] { order: 1; margin-top: 0.5rem; padding: 0.5rem 0.75rem; border: 1px dashed var(--control, #3F4652); border-radius: 6px; font-weight: normal; }
[data-edit-form="success_message"]::before { content: attr(data-edit-caption); display: block; margin-bottom: 0.25rem; font: 600 12px/16px Inter, system-ui, sans-serif; color: var(--muted, #3F4652); }
[data-edit-form="success_message"][data-builder-selected]::before, [data-edit-form="success_message"][data-builder-editing]::before { position: static; display: inline-block; margin: 0 0 0.5rem; }
[data-edit-form="success_message"][data-builder-selected]::before { content: "\\2713  " attr(data-builder-selected); background: #3046C5; color: #ffffff; box-shadow: none; }
[data-edit-form="success_message"][data-builder-editing]::before { content: "\\270E  " attr(data-builder-editing); }
[data-field-id] { position: relative; }
form.atrium-form button[data-builder-plus] { position: absolute; top: 0; right: 4px; z-index: 3; display: flex; align-items: center; justify-content: center; box-sizing: border-box; min-width: 24px; height: 24px; margin: 0; padding: 0; border: 2px solid #3046C5; border-radius: 12px; background: #ffffff; color: #24379E; font: 700 16px/1 Inter, system-ui, sans-serif; cursor: pointer; }
form.atrium-form button[data-builder-plus]:hover { background: #EEF1FD; }
form.atrium-form button[data-builder-plus]:focus-visible { outline: 3px solid #3046C5; outline-offset: 2px; }
form.atrium-form button[data-builder-plus][data-builder-plus-on] { padding: 0 8px; background: #3046C5; color: #ffffff; font-size: 12px; }
form.atrium-form button[data-builder-plus][data-builder-plus-on]::after { content: "\\00a0" attr(data-builder-plus-on); font-weight: 600; }
form.atrium-form button[data-builder-plus][data-end] { top: calc(100% + 6px); }
[data-builder-drop][data-below]::before { bottom: auto; top: 10px; }
[data-builder-dragging] [data-builder-plus] { visibility: hidden; }
[data-builder-dragging] button[data-builder-edge]::after { display: none; }
form.atrium-form button[data-builder-edge] { position: absolute; top: 50%; right: -12px; z-index: 3; box-sizing: border-box; width: 20px; height: 44px; margin: 0; padding: 0; transform: translateY(-50%); border: 2px solid #3046C5; border-radius: 6px; background: #ffffff; color: #24379E; font: 700 14px/1 Inter, system-ui, sans-serif; cursor: ew-resize; touch-action: none; }
form.atrium-form button[data-builder-edge]::before { content: "\\2194"; }
form.atrium-form button[data-builder-edge]::after { content: attr(data-label); position: absolute; top: calc(100% + 4px); right: 0; padding: 1px 6px; border: 2px solid #3046C5; border-radius: 6px; background: #ffffff; color: #24379E; font: 600 12px/16px Inter, system-ui, sans-serif; white-space: nowrap; }
@media (pointer: coarse) {
form.atrium-form button[data-builder-plus] { min-width: 36px; height: 36px; border-radius: 18px; font-size: 20px; }
form.atrium-form button[data-builder-edge] { right: -16px; width: 32px; height: 56px; }
form.atrium-form > .atrium-form__field { padding-top: 3rem; }
form.atrium-form button[data-builder-handle] { max-width: calc(100% - 52px); padding: 14px 12px; font-size: 14px; }
}
[data-edit], [data-edit-form] { cursor: text; }
.atrium-form > button[type="submit"] { cursor: pointer; }
[data-edit="hint"]:empty { display: block; height: 1.25em; line-height: 1.25em; }
[data-builder-selected] [data-edit="hint"]:empty::before { content: attr(data-edit-empty); color: var(--muted, #3F4652); font-style: italic; }
[data-builder-box] { position: relative; display: grid; }
[data-edit="placeholder"] { position: absolute; inset: 0; overflow: hidden; border-style: solid; border-color: transparent; color: var(--muted, #3F4652); white-space: nowrap; }
textarea + [data-edit="placeholder"] { white-space: pre-wrap; overflow-wrap: anywhere; }
[data-builder-selected] [data-edit="placeholder"]:empty::before { content: attr(data-edit-empty); font-style: italic; }
[data-builder-replaced] { display: none !important; }
[data-builder-choices] { display: grid; gap: .35rem; padding-inline-end: .25rem; }
[data-field]:has([data-builder-choices] button) > button[data-builder-edge]:not(:hover)::after { display: none; }
[data-builder-row] { display: flex; gap: .35rem; align-items: center; }
[data-builder-row] > [data-edit] { flex: 1; min-width: 0; min-height: 1.5em; overflow-wrap: anywhere; }
[data-builder-row] > [data-edit]:empty::before { content: attr(data-edit-empty); color: var(--muted, #3F4652); font-style: italic; }
[data-builder-when] { margin: .35rem 0 0; font-weight: bold; }
[data-builder-note] { margin: 0; color: var(--muted, #3F4652); font-size: .875em; }
.atrium-form [data-builder-choice] { justify-self: start; min-width: 2rem; min-height: 2rem; padding: 0 .5rem; border: 1px solid #3046C5; border-radius: 6px; background: #ffffff; color: #24379E; font: 600 13px/1 Inter, system-ui, sans-serif; cursor: pointer; }
.atrium-form [data-builder-choice]:disabled { border: 1px dashed #868D99; color: #5B6270; cursor: default; }
@media (pointer: coarse) { .atrium-form [data-builder-choice] { min-width: 44px; min-height: 44px; } }
[data-edit][contenteditable="true"], [data-edit-form][contenteditable="true"] { text-decoration: none; }
@media (hover: hover) {
[data-builder-selected] [data-edit]:hover, [data-edit-form]:hover { text-decoration: underline dotted; text-underline-offset: 3px; }
[data-edit-form="success_message"]:hover, .atrium-form > button[type="submit"]:hover { outline: 2px dashed #3046C5; outline-offset: 2px; }
}
`

// The form is read at its own size: as wide as the room allows, from a phone's width to the form's own on the site.
const { box, frame, html, state, error, scale, size, wide, paged, schedule, withdraw, restore } = useFrame({
    url: () => props.url,
    body: () => ({ tree: props.tree ?? null, language: props.language }),
    fit: { min: 320, max: 720, page: () => props.page },
    screen: () => props.device,
})
const screen = computed(() => (wide.value < 600 ? 'phone' : 'desktop'))
// Whether the form's own styles give every field the whole row where it is drawn, as in a narrow block of a page.
const stacked = ref(false)
// Why a key did nothing, said in the line above the form for a few seconds.
const told = ref('')
let telling = null

function tell(words) {
    told.value = words
    clearTimeout(telling)
    telling = setTimeout(() => { told.value = '' }, 8000)
}

// A touch has no pointer to hover with: the frames of what is under it would stay where it last touched.
const touch = window.matchMedia('(hover: none)')

// The word being written, the element holding it and what the frame held of it.
const editing = ref(null)
let element = null
let before = ''
let typed = false
// Whether the drawing on its way is only for words already written, which the page holds as they are;
// and whether such a drawing was taken back because another word is being written.
let behind = false
let stale = false
let own = false
// The list of choices the frame shows, `{ mark, lines }` with the lines as they are now; and whether the page still draws the choices as they were.
let shown = null
let outdated = false
let stop = null

const idOf = (node) => node.dataset.fieldId

// A field's frame lies this many pixels beyond its words, for air; a field's own width is that of its words.
const AIR = 8

const { dragging, lift, spent } = useDrag({
    frame,
    scale,
    enabled: () => props.editable && editing.value === null,
    before: () => end(),
    aim,
    drop,
    // A field dragged is faded; one that is made wider or narrower stays as it is.
    lifted: (page, id, drag) => (drag.resize ? null : page.querySelector(`[data-field-id="${CSS.escape(id ?? '')}"]`)),
})

/** The bar a drag draws in the frame: where the field would land, or how wide it would be. */
function bar(page, box, word) {
    const line = page.createElement('div')

    line.setAttribute('data-builder-drop', word)
    // Near the top of the frame the word goes under the bar, where it is not cut off.
    line.toggleAttribute('data-below', box.top < 34)
    Object.assign(line.style, { left: `${box.left}px`, top: `${box.top}px`, width: `${box.width}px`, height: `${box.height}px` })
    page.body.appendChild(line)
}

/** What the pointer says, in the page's own pixels: a field's new width, or the place a field is to be put at. */
function aim({ fx, fy }, drag) {
    const page = frame.value.contentDocument
    const node = page.querySelector(`[data-field-id="${CSS.escape(drag.id)}"]`)
    const form = node.parentElement
    const area = form.getBoundingClientRect()
    const own = node.getBoundingClientRect()

    if (drag.resize) {
        // The edge goes to the nearest of the form's columns.
        const gap = parseFloat(page.defaultView.getComputedStyle(form).columnGap) || 0
        const unit = (area.width - gap * (props.columns - 1)) / props.columns
        const left = own.left + AIR
        const count = Math.min(props.columns, Math.max(1, Math.round((fx - left + gap) / (unit + gap))))
        const word = t('fields.form_builder.columns', { count, total: props.columns })

        bar(page, { left: left + count * unit + (count - 1) * gap - 3, top: own.top + 24, width: 6, height: own.height - 24 }, word)
        drag.target = { columns: count }
        drag.say = t('builder.form.dragging_width', { name: drag.label, count, total: props.columns })
        // The bar says the width; the name that follows the pointer would only cover it.
        drag.ghost.style.display = 'none'

        return
    }

    // The field the pointer is over, or the nearest to it; before it or after it, by the half of it the pointer is in.
    const fields = [...page.querySelectorAll('[data-field-id]')]
    const apart = (one) => {
        const box = one.getBoundingClientRect()

        return Math.hypot(Math.max(box.left - fx, 0, fx - box.right), Math.max(box.top - fy, 0, fy - box.bottom))
    }
    const near = page.elementFromPoint(fx, fy)?.closest('[data-field-id]') ?? [...fields].sort((one, other) => apart(one) - apart(other))[0]
    const box = near.getBoundingClientRect()
    const whole = box.width - 2 * AIR > area.width * 0.75
    const before = whole ? fy < box.top + box.height / 2 : fx < box.left + box.width / 2
    const index = fields.indexOf(near) + (before ? 0 : 1)
    const from = fields.indexOf(node)

    // Where it already is, it stays.
    if (index === from || index === from + 1) return

    drag.target = { index }

    bar(page, whole
        ? { left: box.left + AIR, top: before ? box.top - 4 : box.bottom, width: box.width - 2 * AIR, height: 6 }
        : { left: before ? box.left + AIR - 8 : box.right - AIR + 2, top: box.top + 24, width: 6, height: box.height - 24 }, t('builder.canvas.here'))
}

/** The pointer let go: the field takes the width or the place. */
function drop(done) {
    if (!done.target) return

    if (done.resize) {
        emit('width', { mark: done.id, columns: done.target.columns })
    } else {
        emit('move', { mark: done.id, index: done.target.index })
    }
}

/** A "+" of the page: the place for a field, before the one of that number. */
function plus(page, at, end = false) {
    const button = page.createElement('button')
    const on = props.inserting === at

    button.type = 'button'
    button.tabIndex = -1
    button.setAttribute('data-builder-plus', '')
    button.setAttribute('data-at', String(at))
    button.toggleAttribute('data-end', end)
    button.setAttribute('aria-label', t('builder.form.plus'))
    button.setAttribute('aria-haspopup', 'menu')
    button.setAttribute('aria-expanded', on ? 'true' : 'false')
    button.title = t('builder.form.plus')
    button.textContent = '+'

    if (on) {
        button.setAttribute('data-builder-plus-on', t('builder.form.plus_on'))
    }

    return button
}

/** The marks of the layout: the "+" places, and on the selected field its handle and the grip of its width. */
function decorate() {
    const page = frame.value?.contentDocument

    if (!page || !html.value) return

    page.querySelectorAll('[data-builder-plus], [data-builder-handle], [data-builder-edge]').forEach((node) => node.remove())
    stacked.value = [...page.querySelectorAll('form.atrium-form > .atrium-form__field')].some((field) => page.defaultView.getComputedStyle(field).gridColumnEnd === '-1')

    if (!props.editable) return

    const fields = [...page.querySelectorAll('[data-field-id]')]

    fields.forEach((node, at) => node.appendChild(plus(page, at)))
    // The one for the end of the form stands under the last field.
    fields.at(-1)?.appendChild(plus(page, fields.length, true))

    const node = props.part || !props.selected ? null : page.querySelector(`[data-field-id="${CSS.escape(props.selected)}"]`)

    if (!node) return

    const what = { id: props.selected, label: props.nameOf(props.selected), inside: true }
    const grab = (button, extra = {}) => button.addEventListener('pointerdown', (event) => {
        event.preventDefault()
        event.stopPropagation()
        end()
        lift(event, { ...what, ...extra })
    })
    const handle = page.createElement('button')

    handle.type = 'button'
    handle.tabIndex = -1
    handle.setAttribute('data-builder-handle', '')
    // The name of the field is the handle: what is selected and the way to move it are one chip.
    const selected = t('builder.preview.selected', { place: props.nameOf(props.selected) })

    handle.title = t('builder.canvas.drag')
    handle.setAttribute('aria-label', `${t('builder.canvas.drag')}: ${selected}`)
    handle.textContent = `✥ ${selected}`
    grab(handle)
    node.appendChild(handle)

    // On a phone, and in a narrow place, the fields take the whole row, so there is no width to drag.
    if (screen.value === 'phone' || stacked.value) return

    const edge = page.createElement('button')

    edge.type = 'button'
    edge.tabIndex = -1
    edge.setAttribute('data-builder-edge', '')
    edge.setAttribute('aria-hidden', 'true')
    edge.title = t('builder.form.edge')
    edge.setAttribute('data-label', t('fields.form_builder.columns', { count: Number(node.style.getPropertyValue('--atrium-span')) || props.columns, total: props.columns }))
    grab(edge, { resize: true })
    node.appendChild(edge)
}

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

function push(first) {
    const value = element.textContent.replace(/\s+/g, ' ').trim()

    if (element.dataset.edit === 'option') {
        typeChoice(element, value, first)

        return
    }

    own = true
    emit('text', { ...placeOf(element), value })
    nextTick(() => { own = false })
}

/** The choices change: a line added, removed or moved (`alone`) and the first letters of a choice start a step of the history. */
function change(lines, step) {
    shown.lines = lines
    outdated = true
    own = true
    emit('choices', { mark: shown.mark, lines: [...lines], step })
    nextTick(() => { own = false })
}

/** The text of a choice goes to its line; a new one gets its line, and the heading of its answer, with its first letter. */
function typeChoice(node, value, first) {
    let at = Number(node.dataset.index)
    const lines = [...shown.lines]

    if (at < 0) {
        if (!value) return

        const place = Number(node.dataset.at)
        const added = node.dataset.heading ? [node.dataset.heading, value] : [value]

        lines.splice(place, 0, ...added)
        at = place + added.length - 1

        // The lines after it have moved down: the rows and their buttons say their new places.
        for (const other of node.ownerDocument.querySelectorAll('[data-builder-choices] [data-at]')) {
            if (other === node || Number(other.dataset.at) < place) continue

            other.dataset.at = String(Number(other.dataset.at) + added.length)

            if (other.dataset.index >= 0) other.dataset.index = String(Number(other.dataset.index) + added.length)
        }

        node.dataset.index = String(at)
        arm(node.closest(FIELDS), lines)
    }

    lines[at] = value
    change(lines, first)
}

/** Makes a word writable where it stands; false where it cannot be. */
function begin(node, point = null) {
    const page = frame.value?.contentDocument

    if (!page || !props.editable || !node) return false

    end(false, true)

    // Not on a page about to be replaced: what is typed there would go with it. A drawing that is only
    // for words already written is taken back, and asked for again when this writing ends.
    if (state.value === 'loading') {
        if (!behind || !withdraw()) return false

        stale = true
    }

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
    node.addEventListener('input', () => {
        const first = !typed

        typed = true
        push(first)
    }, { signal })
    node.addEventListener('keydown', (event) => {
        if (place.name === 'option' && choiceKey(node, event)) {
            event.preventDefault()
            event.stopPropagation()
        } else if (event.key === 'Tab') {
            event.preventDefault()
            event.stopPropagation()
            step(node, event.shiftKey ? -1 : 1)
        } else if (event.key === 'Escape' || (event.key === 'Enter' && !event.shiftKey)) {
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

/** Tab while writing: the next or previous text of the same field; past the last one the writing ends. */
function step(node, by) {
    const words = [...node.closest(FIELDS)?.querySelectorAll('[data-edit]') ?? []]
    const next = words[words.indexOf(node) + by]

    if (!next) {
        end(true)

        return
    }

    begin(next)
}

/** The keys a choice has of its own: Enter adds one after it, Backspace takes away an empty one, Alt and the arrows move it. */
function choiceKey(node, event) {
    const at = Number(node.dataset.index)

    if (event.altKey && (event.key === 'ArrowUp' || event.key === 'ArrowDown')) {
        const next = at < 0 ? null : moved(shown.lines, answersOf(node.closest(FIELDS))?.answers ?? null, at, event.key === 'ArrowUp' ? -1 : 1)

        if (next) {
            end(false, true)
            change(next.lines, 'alone')
            drawChoices(next.lines)
            begin(row(next.at))
        }

        return true
    }

    const empty = node.textContent.trim() === ''

    if (event.key === 'Backspace' && empty) {
        const before = rows().indexOf(node) - 1

        end(false, true)

        if (at >= 0) change(without(shown.lines, at), 'alone')

        drawChoices(shown.lines)
        begin(rows()[Math.max(0, before)])

        return true
    }

    if (event.key === 'Enter' && !event.shiftKey && !empty) {
        add(at + 1)

        return true
    }

    return false
}

const rows = () => [...frame.value.contentDocument.querySelectorAll('[data-builder-choices] [data-edit="option"]')]
const row = (at) => rows().find((node) => Number(node.dataset.index) === at)

/** A new choice is written at a place of the lines: it has its line once it has a letter. */
function add(place, heading = null) {
    end(false, true)
    drawChoices(shown.lines, { place, heading })
    begin(rows().find((node) => node.dataset.index === '-1' && Number(node.dataset.at) === place && (node.dataset.heading ?? null) === heading))
}

/** A button of the list of choices: add, move up or down, remove. */
function press(button) {
    const what = button.dataset.builderChoice
    const at = Number(button.dataset.at)

    const answers = answersOf(button.closest(FIELDS))?.answers ?? null

    end(false, true)

    if (what === 'add') {
        // Where the group ends now: what was just written may have moved it.
        const group = groupsOf(shown.lines, answers)[Number(button.dataset.group)]

        add(group.end, group.heading)

        return
    }

    if (what === 'remove') {
        change(without(shown.lines, at), 'alone')
    } else {
        const next = moved(shown.lines, answers, at, what === 'up' ? -1 : 1)

        if (next) change(next.lines, 'alone')
    }

    drawChoices(shown.lines)
}

/** The list above a dependent one, as the page draws it: its name and the answers it offers; null for a list that depends on none. */
function answersOf(field) {
    const code = field.dataset.atriumDepends

    if (!code) return null

    const above = field.ownerDocument.querySelector(`[data-field="${CSS.escape(code)}"]`)
    const drawn = [...(above?.querySelectorAll('option:not([value=""]), input[type="radio"]') ?? [])]
    const answers = new Map(drawn.map((node) => [node.value, (node.closest('label') ?? node).textContent.trim()]))

    return {
        name: above?.querySelector('[data-edit="label"]')?.textContent.trim() || code,
        answers: [...answers].map(([value, label]) => ({ value, label })),
    }
}

function create(page, tag, attributes = {}, text = '') {
    const node = page.createElement(tag)

    for (const [name, value] of Object.entries(attributes)) {
        if (value !== null) node.setAttribute(name, value)
    }

    node.textContent = text

    return node
}

/** A button of the list: a sign, with its words for a screen reader and as a tooltip. */
function choiceButton(page, what, words, sign, { at = null, group = null, disabled = false } = {}) {
    const button = create(page, 'button', { type: 'button', tabindex: '-1', 'data-builder-choice': what, 'data-at': at, 'data-group': group, 'aria-label': words, title: words }, sign)

    button.disabled = disabled

    return button
}

/** What moves and removes the choice of a line; `first` and `last` among those it can change places with. */
function choiceButtons(page, at, text, first, last) {
    const named = (words) => `${words}: ${text}`

    return [
        choiceButton(page, 'up', named(t('fields.form_builder.move_up')), '↑', { at, disabled: first }),
        choiceButton(page, 'down', named(t('fields.form_builder.move_down')), '↓', { at, disabled: last }),
        choiceButton(page, 'remove', named(t('builder.form.choices.remove')), '✕', { at }),
    ]
}

/** A choice of the list: the sign of its kind, its text, to be written, and its buttons. A new one has no line yet. */
function choiceRow(page, sign, { at, place, heading = null, text = '', first = true, last = true }) {
    const holder = create(page, 'div', { 'data-builder-row': '' })
    const word = create(page, 'span', { 'data-edit': 'option', 'data-index': at, 'data-at': place, 'data-heading': heading, 'data-edit-empty': `✎ ${t('builder.form.choices.add')}` }, text)

    holder.append(create(page, 'span', { 'aria-hidden': 'true' }, sign), word, ...(at >= 0 ? choiceButtons(page, at, text, first, last) : []))

    return holder
}

/** A choice just given its line has its buttons at once, and those around it learn whether they are still first or last. */
function arm(field, lines) {
    for (const group of groupsOf(lines, answersOf(field)?.answers ?? null)) {
        group.rows.forEach((at, order) => {
            const holder = field.querySelector(`[data-builder-choices] [data-edit="option"][data-index="${at}"]`).parentElement

            holder.querySelectorAll('button').forEach((node) => node.remove())
            holder.append(...choiceButtons(field.ownerDocument, at, lines[at].trim(), order === 0, order === group.rows.length - 1))
        })
    }
}

/**
 * The list of choices in the selected field, over what the page draws of them: every choice to
 * be written, moved and removed, and for a dependent list under the answer it belongs to.
 * `adding` is a new one being written, `{ place, heading }`. Choices taken from elsewhere stay as
 * they are drawn, with where to change them.
 */
function drawChoices(lines, adding = null) {
    const page = frame.value?.contentDocument

    if (!page || !html.value) return

    page.querySelectorAll('[data-builder-choices]').forEach((node) => node.remove())
    page.querySelectorAll('[data-builder-replaced]').forEach((node) => node.removeAttribute('data-builder-replaced'))

    const field = props.choices && props.editable ? page.querySelector(`[data-field-id="${CSS.escape(props.choices.mark)}"]`) : null

    if (!field) {
        shown = null

        return
    }

    const set = field.querySelector('fieldset')
    const list = create(page, 'div', { 'data-builder-choices': '' })

    if (set) {
        set.appendChild(list)
    } else {
        field.querySelector('select')?.after(list)
    }

    if (props.choices.from) {
        shown = null
        list.appendChild(create(page, 'p', { 'data-builder-note': '' }, `ⓘ ${props.choices.from}`))

        return
    }

    shown = { mark: props.choices.mark, lines }
    set?.querySelectorAll(':scope > label, :scope > [data-atrium-parent], :scope > [data-atrium-first]').forEach((node) => node.setAttribute('data-builder-replaced', ''))

    const above = answersOf(field)
    const sign = set ? '○' : '•'

    for (const [number, group] of groupsOf(lines, above?.answers ?? null).entries()) {
        if (above) {
            const words = group.lost ? `⚠ ${t('builder.form.choices.lost', { field: above.name })}` : t('builder.form.choices.when', { field: above.name, answer: group.answer.label })

            list.appendChild(create(page, 'p', { 'data-builder-when': '' }, words))
        }

        const made = group.rows.map((at, order) => choiceRow(page, sign, { at, place: at, text: lines[at].trim(), first: order === 0, last: order === group.rows.length - 1 }))

        // Where a new one goes among them: after the line before it.
        if (adding && !group.lost && adding.heading === group.heading && (group.rows.includes(adding.place - 1) || adding.place === group.end)) {
            const after = group.rows.filter((at) => at < adding.place).length

            made.splice(after, 0, choiceRow(page, sign, { at: -1, place: adding.place, heading: adding.heading }))
        }

        list.append(...made)

        if (group.lost) continue

        // A group with no choices has one to write in, for the keys and the finger alike.
        list.appendChild(made.length
            ? choiceButton(page, 'add', t('builder.form.choices.add'), `+ ${t('builder.form.choices.add')}`, { group: number })
            : choiceRow(page, sign, { at: -1, place: group.end, heading: group.heading }))
    }
}

/** The list of the choices the editor names, as the form holds them. */
const listChoices = () => drawChoices(props.choices?.lines ?? [])

/** The writing is over: emptied choices and a new one left empty are gone. */
function settleChoices() {
    if (!shown) return

    const left = filled(shown.lines)

    if (left.length !== shown.lines.length) change(left, false)

    drawChoices(shown.lines)
}

/** Ends the writing; the page is drawn again as the site draws it, if anything was typed. With `on` the writing goes on in another word. */
function end(back = false, on = false) {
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

    // The list of choices is its own drawing: the page is not drawn again under it.
    if (node.dataset.edit !== 'option') stale ||= typed

    if (on) return

    settleChoices()

    if (stale) {
        stale = false
        behind = true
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

/** Over a page the form is as wide as the page draws it; else as wide as its own styles make it. */
function fitForm() {
    const form = frame.value?.contentDocument?.querySelector('form.atrium-form')

    if (!form) return

    const width = paged.value ? `${paged.value.width}px` : ''

    form.style.boxSizing = width && 'border-box'
    form.style.width = width
    form.style.maxWidth = width
}

// The kinds of field that have a text in them while they are empty.
const PLACEHELD = ['text', 'email', 'tel', 'number', 'textarea']
const LOOK = ['fontFamily', 'fontSize', 'fontWeight', 'lineHeight', 'letterSpacing', 'textAlign', 'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft', 'borderTopWidth', 'borderRightWidth', 'borderBottomWidth', 'borderLeftWidth']

/**
 * The text of an empty field is written on the field: a drawn input takes no text of the page,
 * so a word with the look of its placeholder lies over it, and the input's own is taken out.
 */
function overlay(input) {
    if (!PLACEHELD.includes(input.type)) return

    const page = input.ownerDocument
    const box = page.createElement('span')
    const word = page.createElement('span')
    const style = page.defaultView.getComputedStyle(input)

    box.setAttribute('data-builder-box', '')
    word.setAttribute('data-edit', 'placeholder')
    word.setAttribute('data-edit-empty', `✎ ${t('builder.form.add_placeholder')}`)
    word.textContent = input.placeholder

    for (const name of LOOK) {
        word.style[name] = style[name]
    }

    input.placeholder = ''
    input.replaceWith(box)
    box.append(input, word)
}

/** Where the "+" of a place is, in the editor's own pixels; the frame is scrolled to show it. */
function anchor(at) {
    const spot = frame.value?.contentDocument?.querySelector(`[data-builder-plus][data-at="${at}"]`)

    if (!spot) return null

    spot.scrollIntoView({ block: 'nearest' })

    const area = frame.value.getBoundingClientRect()
    const place = spot.getBoundingClientRect()

    return {
        left: area.left + place.left * scale.value,
        right: area.left + place.right * scale.value,
        top: area.top + place.top * scale.value,
        bottom: area.top + place.bottom * scale.value,
    }
}

/** The "+" of a place has the focus again, as the menu opened from it closes; with `ifFree`, only where nothing else has it. */
function focusPlus(at, ifFree = false) {
    const page = frame.value?.contentDocument
    const held = document.activeElement

    if (ifFree && held && held !== document.body && !(held === frame.value && page?.activeElement === page?.body)) return

    page?.querySelector(`[data-builder-plus][data-at="${at}"]`)?.focus({ preventScroll: true })
}

defineExpose({ write, anchor, focusPlus, tell, phone: () => screen.value === 'phone', stacked: () => stacked.value, page: () => frame.value?.contentDocument })

function picked(event) {
    // The caret goes where the writing was clicked.
    if (element?.contains(event.target)) return

    event.preventDefault()
    event.stopPropagation()

    const button = event.target.closest?.('[data-builder-choice]')

    if (button) {
        if (event.type === 'click') press(button)

        return
    }

    // A "+" says where the next field goes; the handle and the grip are for dragging, and the click that ends a drag picks nothing.
    const spot = event.target.closest?.('[data-builder-plus]')

    if (spot || spent() || event.target.closest?.('[data-builder-handle], [data-builder-edge]')) {
        end()

        if (spot && event.type === 'click' && !spent()) emit('insert', Number(spot.dataset.at))

        return
    }

    const word = event.target.closest?.(WORDS)
    const field = event.target.closest?.(FIELDS)
    const part = partOf(event.target)
    const writes = event.type === 'click' && (part ? props.part === part : Boolean(word) && idOf(field) === props.selected)

    end(false, writes)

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

    // While something is dragged the frame shows the drag's own marks, not the field under the pointer.
    const name = node && !dragging.value && !node.hasAttribute('data-builder-selected') ? props.nameOf(idOf(node)) : ''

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

    // The field is brought into sight with its handle below it: from its top when it is out of view, else by as much as the handle is cut off.
    const hidden = place.top < 0 || place.top > view.innerHeight - 60

    if (show && (hidden || place.bottom > view.innerHeight - 48)) {
        view.scrollBy(0, hidden ? place.top - 40 : Math.min(place.top - 40, place.bottom + 48 - view.innerHeight))
    }
}

function loaded() {
    const page = frame.value?.contentDocument

    if (!page || !html.value) return

    // The page the writing was in is gone.
    stop?.abort()
    element = null
    editing.value = null
    behind = false
    stale = false
    outdated = false

    const style = page.createElement('style')

    style.textContent = EXTRA
    page.head.appendChild(style)

    // The message after sending stands at the end of the form, with its name: the visitor sees it only after sending.
    page.querySelectorAll('[data-edit-form="success_message"]').forEach((node) => node.setAttribute('data-edit-caption', `✓ ${t('builder.form.words.message')}`))
    // What an empty hint says when its field is selected.
    page.querySelectorAll('[data-edit="hint"]').forEach((node) => node.setAttribute('data-edit-empty', `✎ ${t('builder.form.add_hint')}`))
    page.querySelectorAll('[data-field] input, [data-field] textarea').forEach(overlay)
    // A press on another word or on a button of the list leaves the writing to the click that follows.
    page.addEventListener('mousedown', (event) => {
        if (element && !element.contains(event.target) && event.target.closest?.('[data-edit], [data-builder-choice]')) event.preventDefault()
    }, true)
    page.addEventListener('click', picked, true)
    page.addEventListener('auxclick', picked, true)
    page.addEventListener('mouseover', (event) => touch.matches || hover(event.target.closest?.(FIELDS) ?? null))
    page.addEventListener('mouseout', (event) => event.relatedTarget || hover(null))
    page.addEventListener('submit', (event) => event.preventDefault(), true)
    // Keys pressed in the page stay in its document: the editor is told of them.
    page.addEventListener('keydown', (event) => emit('key', event))

    fitForm()
    restore()
    mark(false)
    listChoices()
    decorate()
    state.value = 'ready'
}

// What is typed changes the form, and the frame keeps what it shows meanwhile.
watch(() => [JSON.stringify(props.tree ?? null), props.language], () => {
    if (own) return

    end(false, true)
    // This drawing shows what the page does not hold.
    behind = false
    schedule()
})
watch(() => [props.inserting, screen.value], decorate)
// The room for the form changes: what has the whole row, and so no width to drag, changes with it.
watch(() => [wide.value, paged.value?.width], () => {
    fitForm()
    mark(false)
    decorate()
}, { flush: 'post' })
// The form is kept in sight above a sheet, and what is selected in it stays in the part that shows.
watch(() => props.lowered, (low) => nextTick(() => {
    if (low) box.value?.scrollIntoView({ block: 'start' })

    mark(true)
}))
// What was said of the width is about the screen and the place it was said on.
watch([screen, stacked], () => { told.value = '' })
watch(() => [props.selected, props.part], ([id, part]) => {
    told.value = ''
    // Writing ends when something else is picked: another field, or another part of the form.
    if (element && (element.dataset.editForm === undefined ? element.closest(FIELDS)?.dataset.fieldId !== id : element.dataset.editForm !== part)) end()

    // Choices changed in the list are not on the page under it: it is drawn again, as the list goes.
    if (outdated) {
        outdated = false
        behind ||= state.value !== 'loading'
        schedule()
    }

    listChoices()
    mark(true)
    decorate()
})

const writing = computed(() => editing.value !== null)

onBeforeUnmount(() => {
    stop?.abort()
    clearTimeout(telling)
})
</script>

<template>
    <section :aria-label="t('builder.preview.title')" :aria-busy="state === 'loading' ? 'true' : 'false'" dusk="builder-preview" :data-state="state">
        <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-sm font-semibold text-fg max-lg:sr-only">{{ t('builder.preview.title') }}</h2>
            <p class="text-sm text-muted" role="status">
                <template v-if="state === 'loading'">⟳ {{ t('builder.preview.updating') }}</template>
                <template v-else-if="dragging">{{ dragging }}</template>
                <template v-else-if="writing">{{ editing === 'option' ? t('builder.form.writing_choice') : t('builder.form.writing') }}</template>
                <template v-else-if="told">{{ told }}</template>
                <template v-else-if="state === 'ready' && screen === 'phone'">{{ t('builder.form.phone_hint') }}</template>
                <template v-else-if="state === 'ready' && stacked && editable">{{ t('builder.form.narrow_hint') }}</template>
                <template v-else-if="state === 'ready'">{{ editable ? t('builder.form.pointer') : t('builder.preview.hint') }}</template>
            </p>
        </div>

        <p v-if="state === 'failed'" role="alert" class="mb-2 rounded-md border-2 border-danger bg-danger-soft px-3 py-2 text-sm font-medium text-danger-soft-fg" dusk="builder-preview-error">⚠ {{ error }}</p>

        <div ref="box" class="relative scroll-mt-20 overflow-hidden rounded-md border border-field bg-surface" :class="lowered ? 'h-[calc(50vh-9.5rem)] min-h-[10rem]' : 'h-[calc(100vh-15rem)] min-h-[28rem]'">
            <iframe
                ref="frame"
                :srcdoc="html"
                :style="size"
                :title="t('builder.preview.title')"
                sandbox="allow-same-origin allow-scripts"
                class="absolute top-0 origin-top-left border-0"
                :class="screen === 'phone' && device === 'phone' ? 'ring-1 ring-field' : ''"
                dusk="builder-frame"
                :data-screen="screen"
                @load="loaded"
            />
        </div>
    </section>
</template>
