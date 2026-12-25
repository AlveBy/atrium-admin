<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, nextTick, onBeforeUnmount, onMounted, provide, ref, watch } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AdminButton from '../../../Components/Admin/UI/AdminButton.vue'
import AdminModal from '../../../Components/Admin/UI/AdminModal.vue'
import ContentLocaleSwitcher from '../../../Components/Admin/Fields/ContentLocaleSwitcher.vue'
import FormBuilderField from '../../../Components/Admin/Fields/FormBuilderField.vue'
import FormAddMenu from '../../../Components/Admin/Builder/FormAddMenu.vue'
import FormPreview from '../../../Components/Admin/Builder/FormPreview.vue'
import Sheet from '../../../Components/Admin/Builder/Sheet.vue'
import { useContentLocale } from '../../../Support/contentLocale'
import { ajaxHeaders } from '../../../Support/csrf'
import { useDraft } from '../../../Support/draft'
import { locate, markOf, prepared, said, same, typed } from '../../../Support/formEditor'
import { linesOf } from '../../../Support/choices'
import { letterOf } from '../../../Support/shortcut'
import { t } from '../../../Support/i18n'

/*
 * The editor of the fields of a form: the form as visitors see it, with the
 * words written where they stand and, in the panel beside it, the settings of
 * what is selected there (a field, the button or the message after sending);
 * the list of the fields is the second view of the same form.
 * What is edited saves itself as a draft (kept, not on the site) a moment
 * later, and goes to the site only when published, like the page editor
 * (Editor.vue), whose draft, undo and versions it shares (Support/draft.js).
 * A form that stands on pages says so before anything is changed: what is
 * published here is changed on all of them.
 *
 * On a screen narrower than a laptop's the form is edited from a bar at the
 * bottom, as the page is: a field selected has its settings in a sheet over
 * the lower part, and the form is kept above it.
 *
 * It is a screen of its own, or, as a `layer`, the window the page editor
 * opens over the page (FormLayer.vue): then it has no heading or way back of
 * its own, Esc closes it, and it tells the page what was published.
 */
const props = defineProps({
    title: { type: String, required: true },
    adminLabel: { type: String, required: true },
    routeName: { type: String, required: true },
    // The fields of the form as the module's form describes them.
    field: { type: Object, required: true },
    // { builder: [fields], button_label: {…}, success_message: {…} }
    tree: { type: [Object, Array], default: null },
    published: { type: [Object, Array], default: null },
    base: { type: String, required: true },
    draft: { type: Object, default: null },
    versions: { type: Array, default: () => [] },
    hidden: { type: Boolean, default: false },
    // edit, preview, draft, discard, publish, usage.
    urls: { type: Object, required: true },
    // Opened over the page editor, in FormLayer.
    layer: { type: Boolean, default: false },
    // Over a page, how wide that page draws the form, `{ width, viewport }`.
    page: { type: Object, default: null },
})

// 'close': Esc, over a page; 'reload': the form is asked for again; 'published': the form went to the site; 'pending': whether it has changes not published.
const emit = defineEmits(['close', 'reload', 'published', 'pending'])

const COMMAND = /Mac|iPhone|iPad/.test(navigator.platform) ? '⌘' : 'Ctrl'
const KEYS = [
    ['undo', `${COMMAND} Z`],
    ['redo', `${COMMAND} Shift Z`],
    ['form.keys.field', '↑ ↓'],
    ['form.keys.move', 'Alt ↑ ↓'],
    ['form.keys.width', 'Alt ← →'],
    ['form.keys.add', '+'],
    ['form.keys.write', 'Enter'],
    ['form.keys.words', 'Tab Shift+Tab'],
    ['form.keys.choices', 'Enter Backspace Alt ↑ ↓'],
    [props.layer ? 'form.keys.out_layer' : 'form.keys.out', 'Esc'],
]

// The form as visitors see it, or the list of its fields; the last one chosen opens next time.
const VIEW = 'atrium.builder.form.view'
const VIEWS = {
    canvas: 'M4 4h16v16H4zM4 9h16M9 9v11',
    list: 'M9 6h11M9 12h11M9 18h11M4 6h1M4 12h1M4 18h1',
}
const view = ref(localStorage.getItem(VIEW) === 'list' ? 'list' : 'canvas')

function choose(next) {
    view.value = next
    localStorage.setItem(VIEW, next)
}

// The screen the form is shown on in the canvas, the room there is or a phone's width; the last one chosen opens next time.
const DEVICE = 'atrium.builder.form.device'
const DEVICES = {
    desktop: 'M4 5h16v11H4zM9 20h6M12 16v4',
    phone: 'M8 3h8v18H8zM11 18h2',
}
const device = ref(localStorage.getItem(DEVICE) === 'phone' ? 'phone' : 'desktop')

function pickDevice(next) {
    device.value = next
    localStorage.setItem(DEVICE, next)
}

// The mark of the field selected: its number, or its key while it is not saved.
const selected = ref(null)
// The part of the form selected instead of a field: the button or the message after sending.
const part = ref(null)
const PARTS = ['button_label', 'success_message']
// Where the next field is to go, while the "+" of the form or the key has been pressed: before the field of that number, at the end past the last.
const inserting = ref(null)
// The "+" the menu of types is open at, in the pixels of the window, and whether it is a sheet from the bottom (a phone's width).
const anchor = ref(null)
const sheet = ref(false)
const asking = ref(false)
const listing = ref(false)
const keys = ref(false)
const list = ref(null)
const stage = ref(null)
const announced = ref('')

// Under the width where the settings fit beside the form (`lg` of Tailwind): a bar at the bottom opens them over the form.
const NARROW = window.matchMedia('(max-width: 1023px)')
const narrow = ref(NARROW.matches)
// What the bar has open: the settings of what is selected.
const sheeted = ref(null)
const PANELS = [
    { key: 'add', mark: '+', label: () => t('builder.phone.add') },
    { key: 'settings', mark: '⚙', label: () => t('builder.settings') },
]

function widthChanged(event) {
    narrow.value = event.matches
}

/** Says what happened to those who cannot see it. */
function say(words) {
    announced.value = ''
    nextTick(() => { announced.value = words })
}

function announce(way) {
    // Emptied first: the same words twice in a row are said twice.
    announced.value = ''
    nextTick(() => { announced.value = t(`builder.said.${way}`) })
}

const {
    tree, published, draft, versions, failed, problem, notice, busy, conflict, unkept, past, dirty, publishable, status,
    date, keep, send, travel, openVersion, reload,
} = useDraft(
    { tree: prepared(props.tree), published: props.published, base: props.base, draft: props.draft, versions: props.versions, urls: props.urls },
    { selected, listing, announce, ops: { same, typed, locate, prepare: prepared } },
)

const { locale, locales, showSwitcher } = useContentLocale(() => [{ name: props.field.name, translatable: true }])
const fallback = computed(() => (locales.value.find((language) => language.default) ?? locales.value[0])?.code)
const switcher = computed(() => [{ name: props.field.name, translatable: true }])

provide('formData', computed(() => ({ name: props.title })))

const fields = computed(() => tree.value?.builder ?? [])
const editable = computed(() => busy.value === null)
const phone = computed(() => view.value === 'canvas' && narrow.value)
// The form is kept above the sheet while the settings are open.
const lowered = computed(() => phone.value && sheeted.value === 'settings')

watch(phone, (now) => { if (!now) sheeted.value = null })
// Selecting on a phone shows what is selected: its settings open in the sheet.
watch([selected, part], ([mark, name]) => {
    if (phone.value && (mark !== null || name !== null)) sheeted.value = 'settings'
})

/** The window or the layer's own box, whichever the form scrolls in. */
const scroller = () => (props.layer ? document.querySelector('[data-form-layer]') : window)

/** A tab of the bar: adding goes to the place after what is selected, the settings open or close. */
function toggle(key) {
    if (key === 'add') {
        sheeted.value = null
        insertAt(locate(tree.value, selected.value)?.index + 1 || fields.value.length)

        return
    }

    sheeted.value = sheeted.value === key ? null : key
    closeMenu(false)
    nextTick(() => document.querySelector(sheeted.value ? '[data-control="close:settings"]' : '[data-control="panel:settings"]')?.focus())
}

function closeSheet() {
    sheeted.value = null
    nextTick(() => document.querySelector('[data-control="panel:settings"]')?.focus())
}

/** What a field is called on the page: its place and its label. */
function nameOf(mark) {
    const at = locate(tree.value, mark)

    if (!at) return ''

    const label = said(at.node.label, locale.value, fallback.value).trim()

    return t('builder.form.field', { number: at.index + 1, label: label.length > 40 ? `${label.slice(0, 39).trimEnd()}…` : label || t('fields.form_builder.untitled') })
}

// A field and a part are never selected together, and nothing is selected while a place for a new field is.
watch(selected, (mark) => {
    if (mark !== null) {
        part.value = null
        inserting.value = null
    }
})
watch(() => fields.value.length, () => { inserting.value = null })

function pickPart(name) {
    part.value = name
    selected.value = null
    inserting.value = null
}

/** The "+" of the form or its key: the next field goes here, and the menu of types opens at the "+". */
async function insertAt(at) {
    if (!editable.value) return

    if (inserting.value === at) return closeMenu()

    selected.value = null
    part.value = null
    // One sheet over the form at a time: the settings of what was selected give way to the types.
    sheeted.value = null
    inserting.value = at
    sheet.value = !window.matchMedia('(min-width: 1024px)').matches

    await nextTick()

    anchor.value = stage.value?.anchor(at) ?? null

    // On a phone the sheet covers the lower half: the "+" is brought above it.
    if (sheet.value && anchor.value && anchor.value.top > window.innerHeight * 0.4) {
        scroller().scrollBy(0, anchor.value.top - window.innerHeight * 0.25)
        anchor.value = stage.value.anchor(at)
    }
}

/** The menu is put away, and the "+" it was open at has the focus again, unless a type was picked. */
function closeMenu(back = true) {
    const at = inserting.value

    inserting.value = null
    anchor.value = null

    // Later than the click that closed it, which puts the focus where it landed: the "+" takes it only if nothing took it.
    if (back && at !== null) setTimeout(() => stage.value?.focusPlus(at, true), 60)
}

/** A type picked in the menu: the field of that type goes to the place of the "+". */
function typePicked(type) {
    const at = inserting.value

    closeMenu(false)
    list.value.add(type, at)
}

/** A field dragged to a place of the form. */
function relocated({ mark, index }) {
    const at = locate(tree.value, mark)

    if (at && list.value.place(at.node._key, index)) {
        nextTick(() => say(t('builder.said.moved', { place: nameOf(mark) })))
    }
}

/** A field given a width of so many columns, by its edge or by the keys. */
function widened({ mark, columns }) {
    const at = locate(tree.value, mark)

    if (!at || Number(at.node.width) === columns) return

    list.value.set(at.node._key, 'width', columns)
    say(t('builder.form.said_width', { count: columns, total: props.field.columns }))
}

function setFields(next) {
    tree.value = { ...tree.value, builder: next }
}

/** The text of the form itself (the button, the message) in the language shown. */
function setForm(name, value) {
    tree.value = { ...tree.value, [name]: { ...tree.value[name], [locale.value]: value } }
}

/** A word written on the page goes where the form keeps it. */
function written({ mark, name, value }) {
    if (mark === null) return setForm(name, value)

    const at = locate(tree.value, mark)

    if (!at) return

    list.value.setText(at.node._key, name, value)
}

/**
 * The choices of a list changed on the form. With `step` the change starts a step of the history;
 * with 'alone' (a line added, removed or moved) nothing typed afterwards joins it either.
 */
async function arranged({ mark, lines, step }) {
    const at = locate(tree.value, mark)

    if (!at) return

    if (step) past.cut()

    list.value.setText(at.node._key, 'options', lines.join('\n'))

    if (step === 'alone') {
        await nextTick()
        past.cut()
    }
}

// What the canvas lists in the selected field, where it is one with choices.
const choices = computed(() => {
    const node = locate(tree.value, selected.value)?.node

    if (!node || !props.field.choiceTypes.includes(node.type)) return null

    if (node.source) {
        const module = props.field.dynamic?.sources?.[node.source]?.label ?? node.source

        return { mark: selected.value, from: node.source === '@target' ? t('builder.form.choices.target') : t('builder.form.choices.records', { module }) }
    }

    return { mark: selected.value, lines: linesOf(said(node.options, locale.value, fallback.value)) }
})

/** What the arrows pick: before or after the selected one, in the order of the form (the fields, the button, the message), the first when none is. */
function neighbour(by) {
    const order = [...fields.value.map(markOf), ...PARTS.map((name) => `@${name}`)]
    const at = order.indexOf(part.value ? `@${part.value}` : selected.value)
    const next = order[at < 0 ? (by > 0 ? 0 : order.length - 1) : at + by]

    if (next === undefined) return

    if (next.startsWith('@')) {
        pickPart(next.slice(1))
    } else {
        selected.value = next
    }
}

/**
 * The keys of the editor, pressed in it or in the form of the canvas. Where
 * words are written they are the words' own, and a window over the editor
 * keeps them too.
 */
function pressed(event) {
    if (event.defaultPrevented || busy.value !== null || document.querySelector('[aria-modal="true"]:not([data-form-layer])')) return

    if (event.target.closest?.('textarea, [contenteditable="true"], select, input:not([type="radio"], [type="checkbox"], [type="button"], [type="submit"])')) return

    const command = event.ctrlKey || event.metaKey

    const at = view.value === 'canvas' && !command ? locate(tree.value, selected.value) : null

    if (props.layer && event.key === 'Escape' && inserting.value === null && !command && !event.altKey) {
        // Over a page, Esc leaves the editor; what is being written, a menu and a sheet have it first.
        emit('close')
    } else if (command && !event.altKey && letterOf(event) === 'z') {
        event.preventDefault()
        travel(event.shiftKey ? 'redo' : 'undo')
    } else if (at && event.altKey && event.key.startsWith('Arrow')) {
        // A field is moved with Alt and the up and down arrows, made wider and narrower with the left and right ones.
        event.preventDefault()

        if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
            const by = event.key === 'ArrowUp' ? -1 : 1

            if (at.index + by >= 0 && at.index + by < fields.value.length) relocated({ mark: selected.value, index: by < 0 ? at.index - 1 : at.index + 2 })
        } else if (stage.value?.phone()) {
            // On the phone screen the width is the desktop's, hidden: it is left as it is, and the line above the form says why.
            stage.value.tell(t('builder.form.width_phone'))
        } else if (stage.value?.stacked()) {
            stage.value.tell(t('builder.form.width_narrow'))
        } else {
            widened({ mark: selected.value, columns: Math.min(props.field.columns, Math.max(1, (Number(at.node.width) || props.field.columns) + (event.key === 'ArrowRight' ? 1 : -1))) })
        }
    } else if (view.value === 'canvas' && !command && !event.altKey && !event.target.closest?.('button, a, summary') && (event.key === '+' || event.key === '=')) {
        // The place of a new field: after the selected one, at the end when none is selected.
        event.preventDefault()
        insertAt(at ? at.index + 1 : fields.value.length)
    } else if (command || event.altKey || event.target.closest?.('button, a, summary')) {
        // Keys of the controls and of the browser stay theirs.
    } else if (event.key === 'Enter' && view.value === 'canvas' && stage.value?.write()) {
        event.preventDefault()
    } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault()
        neighbour(event.key === 'ArrowDown' ? 1 : -1)
    } else if (event.key === 'Escape') {
        selected.value = null
        part.value = null
        inserting.value = null
    }
}

function discard() {
    asking.value = false
    send('discard')
}

/** The form's changes are kept (or the editor says why not), before the editor over a page is put away. */
async function settle() {
    // Until nothing is left: what is changed while a save is on its way is saved too.
    do await keep()
    while (dirty.value && unkept.value === null)

    return unkept.value === null
}

function reloaded() {
    if (props.layer) return emit('reload')

    reload()
}

watch(publishable, (now) => emit('pending', now))
watch(published, () => emit('published'))

defineExpose({ settle })

// Where the form stands on the site: asked once, the notice is there before the first change.
const places = ref([])

onMounted(async () => {
    window.addEventListener('keydown', pressed)
    NARROW.addEventListener('change', widthChanged)

    try {
        const response = await fetch(props.urls.usage, { headers: ajaxHeaders() })

        if (response.ok) {
            places.value = (await response.json()).places
        }
    } catch {
        // The notice is missing, the editor works.
    }
})

onBeforeUnmount(() => {
    window.removeEventListener('keydown', pressed)
    NARROW.removeEventListener('change', widthChanged)
})

const banner = 'mb-3 rounded-md border px-4 py-2 text-sm font-medium'
const input = 'mt-1 w-full rounded-md border border-field bg-surface px-3 py-2 font-normal text-fg focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus disabled:opacity-60'
</script>

<template>
    <Head v-if="!layer" :title="t('builder.form.title', { title })" />

    <nav v-if="!layer" class="mb-3 text-sm" aria-label="Breadcrumb">
        <ol class="flex flex-wrap items-center gap-1.5">
            <li><Link :href="route(`${routeName}.index`)" class="text-muted hover:text-accent">{{ adminLabel }}</Link></li>
            <li class="text-muted" aria-hidden="true">›</li>
            <li><Link :href="urls.edit" class="text-muted hover:text-accent" dusk="builder-back">{{ title }}</Link></li>
        </ol>
    </nav>

    <!-- The buttons have a row of their own: the words about the draft change length as it saves, and must not move the page under the pointer. -->
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <h1 v-if="!layer" class="text-2xl font-bold text-fg">{{ t('builder.form.title', { title }) }}</h1>
        <p class="rounded-md border border-field bg-surface px-3 py-1 text-sm text-fg" role="status" dusk="builder-status" :data-status="status.key">
            <span aria-hidden="true">{{ status.sign }}</span> {{ status.text }}
        </p>
        <AdminButton v-if="unkept" variant="secondary" size="sm" :disabled="busy !== null" dusk="builder-retry" @click="keep()">{{ t('builder.retry') }}</AdminButton>
        <!-- The chosen view has a tick and a thick border, so colour is not the only sign. -->
        <div class="flex items-center gap-1 rounded-md bg-surface p-0.5 ring-1 ring-field" role="group" :aria-label="t('builder.view.label')">
            <button
                v-for="(drawing, key) in VIEWS"
                :key="key"
                type="button"
                class="inline-flex items-center gap-1.5 rounded-md border-2 px-3 py-1 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-focus max-lg:min-h-11"
                :class="view === key ? 'border-accent bg-accent-soft text-accent-soft-fg' : 'border-transparent text-fg hover:bg-hover'"
                :aria-pressed="view === key ? 'true' : 'false'"
                :dusk="`builder-view-${key}`"
                @click="choose(key)"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path :d="drawing" /></svg>
                {{ t(`builder.form.view.${key}`) }}
                <span v-if="view === key" aria-hidden="true">✓</span>
            </button>
        </div>
        <!-- Under a tablet's width the form is a phone's width already; the chosen screen has a tick and a thick border too. -->
        <div v-if="view === 'canvas'" class="flex items-center gap-1 rounded-md bg-surface p-0.5 ring-1 ring-field max-md:hidden" role="group" :aria-label="t('builder.screens.label')" dusk="form-screens">
            <button
                v-for="(drawing, key) in DEVICES"
                :key="key"
                type="button"
                class="inline-flex items-center gap-1.5 rounded-md border-2 px-3 py-1 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-focus"
                :class="device === key ? 'border-accent bg-accent-soft text-accent-soft-fg' : 'border-transparent text-fg hover:bg-hover'"
                :aria-pressed="device === key ? 'true' : 'false'"
                :dusk="`form-screen-${key}`"
                @click="pickDevice(key)"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path :d="drawing" /></svg>
                {{ t(`fields.layout.screens.${key}`) }}
                <span v-if="device === key" aria-hidden="true">✓</span>
            </button>
        </div>
        <div class="flex w-full flex-wrap justify-end gap-2 max-lg:[&>*]:min-h-11">
            <AdminButton v-if="!layer" variant="secondary" class="max-sm:hidden" :href="urls.edit">{{ t('builder.back') }}</AdminButton>
            <AdminButton variant="secondary" :disabled="busy !== null || !past.canUndo.value" :title="`${COMMAND} Z`" dusk="builder-undo" @click="travel('undo')"><span aria-hidden="true">↶</span> {{ t('builder.undo') }}</AdminButton>
            <AdminButton variant="secondary" :disabled="busy !== null || !past.canRedo.value" :title="`${COMMAND} Shift Z`" dusk="builder-redo" @click="travel('redo')"><span aria-hidden="true">↷</span> {{ t('builder.redo') }}</AdminButton>
            <AdminButton variant="secondary" class="max-sm:hidden" dusk="builder-keys" @click="keys = true"><span aria-hidden="true">⌨</span> {{ t('builder.keys.button') }}</AdminButton>
            <AdminButton v-if="versions.length" variant="secondary" :disabled="busy !== null" dusk="builder-versions" @click="listing = true">{{ t('builder.versions.button') }}</AdminButton>
            <AdminButton v-if="dirty || draft" variant="secondary" :disabled="busy !== null" dusk="builder-discard" @click="asking = true">{{ t('builder.discard.button') }}</AdminButton>
            <AdminButton :disabled="busy !== null || !publishable" :loading="busy === 'publish'" dusk="builder-publish" @click="send('publish')">{{ t('builder.publish') }}</AdminButton>
        </div>
    </div>

    <p v-if="places.length" :class="[banner, 'border-field bg-surface-alt text-fg']" dusk="form-places">
        ⓘ {{ t('builder.form.places') }}
        <span class="font-normal">
            <template v-for="(place, index) in places" :key="place.url">
                <template v-if="index > 0">, </template>
                <a :href="place.url" class="underline">{{ place.title }}</a> ({{ place.where }})
            </template>
        </span>
    </p>
    <p v-if="draft?.stale" :class="[banner, 'border-warning-soft-fg bg-warning-soft text-warning-soft-fg']" dusk="builder-stale">⚠ {{ t('builder.stale') }}</p>
    <p v-if="hidden" :class="[banner, 'border-field bg-surface-alt text-fg']" dusk="builder-hidden">ⓘ {{ t('builder.form.hidden') }}</p>
    <p v-if="notice" :class="[banner, 'border-success bg-success-soft text-success-soft-fg']" role="status" dusk="builder-notice">✓ {{ notice }}</p>
    <p v-if="problem" :class="[banner, 'border-2 border-danger bg-danger-soft text-danger-soft-fg']" role="alert" dusk="builder-problem">⚠ {{ problem }}</p>
    <p class="sr-only" role="status" aria-live="polite" dusk="builder-announcement">{{ announced }}</p>

    <ContentLocaleSwitcher v-if="showSwitcher" v-model="locale" :locales="locales" :fields="switcher" />

    <!-- Nothing is changed while the server is putting another form here. -->
    <div :inert="busy === 'publish' || busy === 'discard' || busy === 'version'" class="grid gap-6" :class="[view === 'canvas' ? 'lg:grid-cols-[minmax(0,1fr)_26rem]' : '', phone ? (lowered ? 'pb-[calc(50vh+4rem)]' : 'pb-20') : '']">
        <div v-if="view === 'canvas'" class="min-w-0">
            <FormPreview
                ref="stage"
                :url="urls.preview"
                :tree="tree"
                :language="locale"
                :selected="selected"
                :part="part"
                :name-of="nameOf"
                :editable="editable"
                :inserting="inserting"
                :columns="field.columns"
                :device="device"
                :page="page"
                :choices="choices"
                :lowered="lowered"
                @select="selected = $event"
                @part="pickPart"
                @insert="insertAt"
                @move="relocated"
                @width="widened"
                @text="written"
                @choices="arranged"
                @key="pressed"
            />
        </div>

        <!-- On a phone the settings are a sheet over the lower part of the form, opened by what is selected and by the bar. -->
        <component
            :is="phone ? Sheet : 'div'"
            v-show="!phone || sheeted === 'settings'"
            v-bind="phone ? { title: t('builder.settings'), name: 'settings' } : { dusk: 'form-panel' }"
            class="min-w-0"
            @close="closeSheet"
        >
            <div class="space-y-4">
            <!-- The list view has the texts of the form beside its rows; the form view has them in the panel of the button and of the message. -->
            <section v-if="view === 'list'" class="rounded-md border border-line bg-surface p-3" :aria-label="t('builder.form.texts')">
                <h2 class="text-sm font-semibold text-fg">{{ t('builder.form.texts') }}</h2>
                <label class="mt-2 block text-sm text-fg">
                    {{ t('builder.form.button') }}
                    <input type="text" :class="input" :value="tree.button_label?.[locale] ?? ''" maxlength="255" :disabled="!editable" dusk="form-button" @input="setForm('button_label', $event.target.value)">
                </label>
                <label class="mt-2 block text-sm text-fg">
                    {{ t('builder.form.message') }}
                    <textarea :class="input" rows="2" :value="tree.success_message?.[locale] ?? ''" :disabled="!editable" dusk="form-message" @input="setForm('success_message', $event.target.value)" />
                </label>
            </section>

            <FormBuilderField
                ref="list"
                :model-value="fields"
                :name="field.name"
                :label="view === 'list' ? t('builder.form.fields') : ''"
                :types="field.types"
                :choice-types="field.choiceTypes"
                :columns="field.columns"
                :max-items="field.maxItems"
                :dynamic="field.dynamic"
                :disabled="!editable"
                :selected="selected"
                :preview="view === 'list'"
                :only="view === 'canvas'"
                @update:model-value="setFields"
                @select="selected = $event"
            />

            <template v-if="view === 'canvas'">
                <section v-if="part === 'button_label'" class="rounded-md border border-line bg-surface-alt p-3" :aria-label="t('builder.form.words.button')" dusk="form-part-button">
                    <label class="block text-sm font-medium text-fg">
                        {{ t('builder.form.button') }}
                        <input type="text" :class="input" :value="tree.button_label?.[locale] ?? ''" maxlength="255" :disabled="!editable" dusk="form-button" @input="setForm('button_label', $event.target.value)">
                    </label>
                </section>
                <section v-else-if="part === 'success_message'" class="rounded-md border border-line bg-surface-alt p-3" :aria-label="t('builder.form.words.message')" dusk="form-part-message">
                    <label class="block text-sm font-medium text-fg">
                        {{ t('builder.form.message') }}
                        <textarea :class="input" rows="3" :value="tree.success_message?.[locale] ?? ''" :disabled="!editable" dusk="form-message" @input="setForm('success_message', $event.target.value)" />
                    </label>
                </section>
                <p v-else-if="selected === null" class="rounded-md border border-dashed border-field px-3 py-2 text-sm text-fg" dusk="form-nothing">{{ t('builder.form.nothing') }}</p>
            </template>
            </div>
        </component>
    </div>

    <!-- The tabs say what they open in words, and the one open has a tick and a thick border. -->
    <nav v-if="phone && editable" class="fixed inset-x-0 bottom-0 z-40 flex h-16 gap-1 border-t border-field bg-surface p-1.5" :aria-label="t('builder.phone.bar')" dusk="builder-bar">
        <button
            v-for="panel in PANELS"
            :key="panel.key"
            type="button"
            class="flex min-h-12 flex-1 flex-col items-center justify-center rounded-md border-2 px-1 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-focus"
            :class="(panel.key === 'add' ? inserting !== null : sheeted === panel.key) ? 'border-accent bg-accent-soft text-accent-soft-fg' : 'border-transparent text-fg hover:bg-hover'"
            :aria-expanded="(panel.key === 'add' ? inserting !== null : sheeted === panel.key) ? 'true' : 'false'"
            :data-control="`panel:${panel.key}`"
            :dusk="`bar-${panel.key}`"
            @click="toggle(panel.key)"
        >
            <span aria-hidden="true">{{ (panel.key === 'add' ? inserting !== null : sheeted === panel.key) ? '✓' : panel.mark }}</span>
            {{ panel.label() }}
        </button>
    </nav>

    <FormAddMenu
        v-if="view === 'canvas' && inserting !== null && anchor"
        :title="inserting < fields.length ? t('builder.form.insert', { place: nameOf(markOf(fields[inserting])) }) : t('builder.form.insert_end')"
        :types="field.types"
        :box="anchor"
        :sheet="sheet"
        :pages="() => [stage?.page()].filter(Boolean)"
        @pick="typePicked"
        @close="closeMenu()"
    />

    <AdminModal :show="asking" :title="t('builder.discard.title')" @close="asking = false">
        <p class="text-fg">{{ t('builder.form.discard') }}</p>
        <template #footer>
            <AdminButton variant="secondary" @click="asking = false">{{ t('common.cancel') }}</AdminButton>
            <AdminButton variant="danger" dusk="builder-discard-confirm" @click="discard">{{ t('builder.discard.button') }}</AdminButton>
        </template>
    </AdminModal>

    <AdminModal :show="conflict !== null" :title="t('builder.conflict.title')" @close="conflict = null">
        <p class="text-fg" dusk="builder-conflict">{{ conflict?.message }}</p>
        <p class="mt-2 text-sm text-muted">{{ t('builder.conflict.hint') }}</p>
        <template #footer>
            <AdminButton variant="secondary" dusk="builder-conflict-reload" @click="reloaded">{{ t('builder.conflict.reload') }}</AdminButton>
            <AdminButton variant="danger" dusk="builder-conflict-force" @click="send(conflict.step, true)">{{ t('builder.conflict.force') }}</AdminButton>
        </template>
    </AdminModal>

    <AdminModal :show="keys" :title="t('builder.keys.title')" max-width="lg" @close="keys = false">
        <p class="text-sm text-muted">{{ t('builder.keys.hint') }}</p>
        <dl class="mt-3 divide-y divide-line" dusk="builder-key-list">
            <div v-for="[name, pressedKeys] in KEYS" :key="name" class="flex items-center justify-between gap-4 py-2 text-sm">
                <dt class="text-fg">{{ t(`builder.${name}`) }}</dt>
                <dd><kbd class="whitespace-nowrap rounded border border-field bg-surface-alt px-2 py-0.5 font-sans text-fg">{{ pressedKeys }}</kbd></dd>
            </div>
        </dl>
    </AdminModal>

    <AdminModal :show="listing" :title="t('builder.versions.title')" max-width="lg" @close="listing = false">
        <p class="text-sm text-muted">{{ t('builder.versions.hint') }}</p>
        <p v-if="dirty" class="mt-2 text-sm font-medium text-fg">⚠ {{ t('builder.versions.replaces') }}</p>
        <ul class="mt-3 max-h-96 divide-y divide-line overflow-y-auto">
            <li v-for="(version, index) in versions" :key="version.id" class="flex items-center justify-between gap-3 py-2" :dusk="`builder-version-${index}`">
                <div class="min-w-0 text-sm text-fg">
                    <p class="font-medium">
                        {{ version.at ? date(version.at) : t('history.versions.baseline') }}
                        <span v-if="version.current" class="ml-1 rounded border border-field px-1.5 text-xs">{{ t('builder.versions.current') }}</span>
                    </p>
                    <p v-if="version.at" class="text-muted">
                        {{ version.admin || t('history.system') }}<template v-if="version.source"> · {{ t(`history.sources.${version.source}`) }}</template>
                    </p>
                </div>
                <AdminButton variant="secondary" size="sm" :dusk="`builder-open-version-${index}`" @click="openVersion(version)">{{ t('builder.versions.open') }}</AdminButton>
            </li>
        </ul>
    </AdminModal>
</template>
