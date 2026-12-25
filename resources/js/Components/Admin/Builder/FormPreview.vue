<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { MARKS, useFrame } from '../../../Support/canvas/frame'
import { useDrag } from '../../../Support/canvas/drag'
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
    // How wide the page the editor was opened from draws the form, `{ width, viewport }`, or null.
    page: { type: Object, default: null },
    // A sheet of the phone's bar covers the lower half of the screen: the form is kept above it.
    lowered: { type: Boolean, default: false },
})

const emit = defineEmits(['select', 'part', 'text', 'key', 'insert', 'move', 'width'])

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

    // On a phone the fields take the whole row, so there is no width to drag.
    if (screen.value === 'phone') return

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
    node.addEventListener('input', () => { typed = true; push() }, { signal })
    node.addEventListener('keydown', (event) => {
        if (event.key === 'Tab') {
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
    if (typed || stale) {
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

defineExpose({ write, anchor, focusPlus, tell, phone: () => screen.value === 'phone', page: () => frame.value?.contentDocument })

function picked(event) {
    // The caret goes where the writing was clicked.
    if (element?.contains(event.target)) return

    event.preventDefault()
    event.stopPropagation()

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

    const style = page.createElement('style')

    style.textContent = EXTRA
    page.head.appendChild(style)

    // The message after sending stands at the end of the form, with its name: the visitor sees it only after sending.
    page.querySelectorAll('[data-edit-form="success_message"]').forEach((node) => node.setAttribute('data-edit-caption', `✓ ${t('builder.form.words.message')}`))
    // What an empty hint says when its field is selected.
    page.querySelectorAll('[data-edit="hint"]').forEach((node) => node.setAttribute('data-edit-empty', `✎ ${t('builder.form.add_hint')}`))
    page.querySelectorAll('[data-field] input, [data-field] textarea').forEach(overlay)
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
    decorate()
    state.value = 'ready'
}

// What is typed changes the form, and the frame keeps what it shows meanwhile.
watch(() => [JSON.stringify(props.tree ?? null), props.language], () => {
    if (own) return

    end()
    // This drawing shows what the page does not hold.
    behind = false
    schedule()
})
watch(() => [props.inserting, screen.value], decorate)
watch(() => paged.value?.width, () => {
    fitForm()
    mark(false)
})
// The form is kept in sight above a sheet, and what is selected in it stays in the part that shows.
watch(() => props.lowered, (low) => nextTick(() => {
    if (low) box.value?.scrollIntoView({ block: 'start' })

    mark(true)
}))
// What was said of the width is about the screen it was said on.
watch(screen, () => { told.value = '' })
watch(() => [props.selected, props.part], ([id, part]) => {
    told.value = ''
    // Writing ends when something else is picked: another field, or another part of the form.
    if (element && (element.dataset.editForm === undefined ? element.closest(FIELDS)?.dataset.fieldId !== id : element.dataset.editForm !== part)) end()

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
                <template v-else-if="writing">{{ t('builder.form.writing') }}</template>
                <template v-else-if="told">{{ told }}</template>
                <template v-else-if="state === 'ready' && screen === 'phone'">{{ t('builder.form.phone_hint') }}</template>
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
