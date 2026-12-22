<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, nextTick, onBeforeUnmount, onMounted, ref, useSlots, watch } from 'vue'
import Palette from './Palette.vue'
import Outline from './Outline.vue'
import Settings from './Settings.vue'
import ScreenSwitcher from './ScreenSwitcher.vue'
import TemplateChooser from './TemplateChooser.vue'
import SectionPicker from './SectionPicker.vue'
import Sheet from './Sheet.vue'
import { SMALL_BUTTON } from './classes'
import * as layout from '../../../Support/layoutTree'
import { initialValue } from '../../../Support/contentLocale'
import { letterOf } from '../../../Support/shortcut'
import { t } from '@atrium/Support/i18n'

/*
 * The block editor: the palette and the structure of the page, the settings of
 * what is selected, and, when given one, a preview between them. As a canvas
 * the preview is the page edited, with the settings beside it and the palette
 * and the structure put away. Every change
 * emits the whole tree, and nothing is emitted until something changes. The
 * screen width chosen here is the one the preview shows and the settings per
 * width are written for.
 *
 * Whatever is done with the mouse has a button: adding, ordering, moving to
 * another column and deleting. What happened is said to screen readers, and
 * the keyboard stays on the node that moved.
 *
 * While the page is empty, and until "Empty" is chosen, the landing templates
 * are offered above it. Ready sections of the library are added to any page.
 *
 * `press` takes a key meant for what is selected, for an editor that has keys.
 *
 * On a screen narrower than a laptop's the canvas is edited from a bar at the
 * bottom: adding, the structure, the settings and the screen width each open
 * a panel over the lower part of the page, one at a time. A phone starts on
 * the phone width, so the page is drawn as it is on a phone.
 */
const props = defineProps({
    modelValue: { type: [Object, Array, String], default: null },
    types: { type: Array, default: () => [] },
    sectionFields: { type: Array, default: () => [] },
    columnFields: { type: Array, default: () => [] },
    // The settings every block has besides those of its type.
    blockFields: { type: Array, default: () => [] },
    // What a node may set per screen width: { desktop: { section, column, block }, … }.
    screenFields: { type: Object, default: () => ({}) },
    maxSections: { type: Number, default: 100 },
    maxColumns: { type: Number, default: 12 },
    maxBlocks: { type: Number, default: 100 },
    version: { type: Number, default: 1 },
    // The landing templates an empty page is offered.
    templates: { type: Array, default: () => [] },
    // The section library: { categories, sections }.
    library: { type: Object, default: () => ({ categories: [], sections: [] }) },
    disabled: { type: Boolean, default: false },
    selected: { type: String, default: null },
    // The node the server refused, and why.
    failed: { type: String, default: null },
    problem: { type: String, default: null },
    drawn: { type: Array, default: null },
    // outline: the structure beside the preview; canvas: the preview alone, given one.
    view: { type: String, default: 'outline' },
})

const emit = defineEmits(['update:modelValue', 'update:selected'])

const slots = useSlots()
const root = ref(null)
const said = ref('')
const screen = ref(window.matchMedia('(max-width: 767px)').matches ? 'phone' : 'desktop')
const tree = computed(() => props.modelValue)
const canvas = computed(() => props.view === 'canvas' && Boolean(slots.preview))

// Under the width where the settings fit beside the page (`lg` of Tailwind).
const NARROW = window.matchMedia('(max-width: 1023px)')
const narrow = ref(NARROW.matches)
const phone = computed(() => canvas.value && narrow.value)
// What the bottom bar has open: add, structure, settings or screen.
const sheet = ref(null)
const PANELS = [
    { key: 'add', mark: '+', label: () => t('builder.phone.add') },
    { key: 'structure', mark: '☰', label: () => t('builder.view.outline') },
    { key: 'settings', mark: '⚙', label: () => t('builder.settings') },
    { key: 'screen', mark: '▯', label: () => t('builder.phone.screen') },
]
const sheetTitle = computed(() => PANELS.find((panel) => panel.key === sheet.value)?.label() ?? '')

function widthChanged(event) {
    narrow.value = event.matches
}

onMounted(() => NARROW.addEventListener('change', widthChanged))
onBeforeUnmount(() => NARROW.removeEventListener('change', widthChanged))
watch(phone, (now) => { if (!now) sheet.value = null })

/** A tab of the bar opens its panel, or puts it away when it is open already. */
function toggle(key) {
    sheet.value = sheet.value === key ? null : key
    focus(sheet.value ? `close:${key}` : `panel:${key}`)
}

function close() {
    const key = sheet.value
    sheet.value = null
    focus(`panel:${key}`)
}

const startedEmpty = ref(false)
const choosing = computed(() => !props.disabled && !startedEmpty.value && props.templates.length > 0 && !layout.sectionsOf(tree.value).length)

function typeLabel(block) {
    return props.types.find((item) => item.type === block.type)?.label || block.type
}

/** "Section 1, column 2, block 1 (Text)" of a node, in the tree given. */
function placeOf(inTree, id) {
    const at = layout.locate(inTree, id)
    if (!at) return ''

    const place = { section: at.s + 1, column: (at.c ?? 0) + 1, block: (at.b ?? 0) + 1 }

    return t(`fields.layout.places.${at.kind}`, at.kind === 'block' ? { ...place, type: typeLabel(at.node) } : place)
}

/** What a node is called on the canvas: its place, and only its type for a block. */
function nameOf(inTree, id) {
    const at = layout.locate(inTree, id)

    return at?.kind === 'block' ? typeLabel(at.node) : placeOf(inTree, id)
}

function announce(key, place) {
    // Emptied first: the same words twice in a row are said twice.
    said.value = ''
    nextTick(() => { said.value = t(`builder.said.${key}`, { place }) })
}

/** Puts the keyboard on the first of these controls that can take it. */
function focus(...controls) {
    nextTick(() => {
        for (const control of controls) {
            const element = root.value?.querySelector(`[data-control="${control}"]:not([disabled])`)

            if (element) {
                element.focus()
                return
            }
        }
    })
}

const select = (id) => emit('update:selected', id)

function startEmpty() {
    startedEmpty.value = true
    focus('add-section')
}

/** The copy of a template becomes the page's tree. */
function startFrom({ tree: next, name }) {
    emit('update:modelValue', next)
    announce('template', name)
    focus(`select:${layout.sectionsOf(next)[0]?.id}`, 'add-section')
}

const picking = ref(false)
// Where a ready section goes at first: after the section of what is selected, else at the end.
const pickAfter = computed(() => layout.locate(tree.value, props.selected)?.s ?? layout.sectionsOf(tree.value).length - 1)

/** The copy of a ready section goes into the page where it was asked to. */
function insertReady({ sections, name, index }) {
    const first = sections[0].id
    emit('update:modelValue', layout.insertSections(tree.value, props.version, sections, index))
    picking.value = false
    select(first)
    announce('section', name)
    focus(`select:${first}`)
}

/** The settings a new node starts with: those its fields have a default for. */
function defaults(fields) {
    return Object.fromEntries(fields
        .filter((field) => field.default !== null && field.default !== undefined)
        .map((field) => [field.name, initialValue(field, undefined)]))
}

const newColumn = () => ({ id: layout.newId('c'), settings: defaults(props.columnFields), blocks: [] })
const newSection = () => ({ id: layout.newId('s'), settings: defaults(props.sectionFields), columns: [newColumn()] })

function newBlock(key) {
    const type = props.types.find((item) => item.type === key)

    return { id: layout.newId('b'), type: type.type, settings: defaults([...type.fields, ...props.blockFields]) }
}

const columnIsFull = (columnId) => layout.blocksOf(layout.locate(tree.value, columnId)?.column).length >= props.maxBlocks

// Whether a pressed palette button has nowhere to put its block.
const full = computed(() => {
    const at = layout.target(tree.value, props.selected)

    if (at) return columnIsFull(at.columnId)

    return !layout.locate(tree.value, props.selected) && layout.sectionsOf(tree.value).length >= props.maxSections
})

function change(next, key, id) {
    emit('update:modelValue', next)
    announce(key, placeOf(next, id))
}

function addSection() {
    const section = newSection()
    change(layout.addSection(tree.value, props.version, section), 'added', section.id)
    select(section.id)
    sheet.value = null
}

function addColumn(sectionId) {
    const column = newColumn()
    change(layout.addColumn(tree.value, props.version, sectionId, column), 'added', column.id)
    select(column.id)
}

/** A palette button: after what is selected, in a section of its own when the page has no column. */
function addBlock(key) {
    const block = newBlock(key)
    let next = tree.value
    let at = layout.target(next, props.selected)

    if (!at) {
        const found = props.selected ? layout.locate(next, props.selected) : null
        const column = newColumn()
        next = found
            ? layout.addColumn(next, props.version, found.section.id, column)
            : layout.addSection(next, props.version, { id: layout.newId('s'), settings: defaults(props.sectionFields), columns: [column] })
        at = { columnId: column.id, index: 0 }
    }

    change(layout.addBlock(next, props.version, at.columnId, block, at.index), 'added', block.id)
    select(block.id)
    sheet.value = null
}

function dropBlock({ type, column, index }) {
    const block = newBlock(type)
    change(layout.addBlock(tree.value, props.version, column, block, index), 'added', block.id)
    select(block.id)
}

function moveBlock({ id, column, index = null }) {
    change(layout.moveBlock(tree.value, props.version, id, column, index), 'moved', id)
    select(id)
    focus(`select:${id}`)
}

function stepNode({ id, by }) {
    change(layout.step(tree.value, props.version, id, by), 'moved', id)
    const [one, other] = by < 0 ? ['up', 'down'] : ['down', 'up']
    focus(`${one}:${id}`, `${other}:${id}`)
}

function copyNode(id) {
    const { tree: next, id: made } = layout.duplicate(tree.value, props.version, id)
    change(next, 'copied', made)
    select(made)
}

function arrange({ id, spans }) {
    change(layout.setRow(tree.value, props.version, id, spans, newColumn), 'columns', id)
}

function removeNode(id) {
    const at = layout.locate(tree.value, id)
    const around = at.kind === 'section'
        ? layout.sectionsOf(tree.value)
        : at.kind === 'column' ? layout.columnsOf(at.section) : layout.blocksOf(at.column)
    const index = around.findIndex((node) => node.id === id)
    const neighbour = around[index + 1] ?? around[index - 1]
    const parent = at.kind === 'column' ? at.section.id : at.column?.id
    const place = placeOf(tree.value, id)
    const next = layout.remove(tree.value, props.version, id)

    emit('update:modelValue', next)
    announce('removed', place)

    if (props.selected && !layout.locate(next, props.selected)) {
        select(null)
    }

    focus(
        ...(neighbour ? [`select:${neighbour.id}`] : []),
        ...(parent ? [`select:${parent}`] : []),
        'add-section',
    )
}

/** The node an arrow leads to: up and down among those of its kind, sideways among the columns of its section. */
function beside(at, key) {
    const columns = layout.columnsOf(at.section)

    if (key === 'ArrowLeft' || key === 'ArrowRight') {
        const column = at.kind === 'section' ? null : columns[at.c + (key === 'ArrowLeft' ? -1 : 1)]

        return column && ((at.kind === 'block' && layout.blocksOf(column)[0]) || column)
    }

    const sections = layout.sectionsOf(tree.value)
    const every = at.kind === 'section'
        ? sections
        : sections.flatMap(layout.columnsOf).flatMap((column) => (at.kind === 'column' ? [column] : layout.blocksOf(column)))

    return every[every.findIndex((node) => node.id === at.node.id) + (key === 'ArrowUp' ? -1 : 1)]
}

/** Selects with a key, and says what. */
function choose(node) {
    select(node.id)
    announce('selected', placeOf(tree.value, node.id))
}

/**
 * A key pressed where no words are written: Escape, the arrows, Enter, Delete
 * and Ctrl+D (⌘ on a Mac). A list and a choice of one keep their arrows and
 * Enter, a button and a link their Enter.
 */
function press(event) {
    const at = layout.locate(tree.value, props.selected)
    const command = event.ctrlKey || event.metaKey
    const arrow = event.key.startsWith('Arrow')
    const taken = (selector) => event.target.closest?.(selector)

    if (!at || props.disabled || ((arrow || event.key === 'Enter') && taken('select, input'))) return

    if (event.key === 'Enter' && taken('button, a, summary')) return

    let act = null

    if (event.key === 'Escape') {
        act = () => (at.kind === 'section' ? select(null) : choose(at.section))
    } else if (command && letterOf(event) === 'd') {
        // Taken even without room: the browser would bookmark the page.
        event.preventDefault()
        act = layout.roomForCopy(tree.value, at.node.id, props.maxSections, props.maxBlocks) ? () => copyNode(at.node.id) : null
    } else if (!command && (event.key === 'Delete' || event.key === 'Backspace')) {
        act = () => removeNode(at.node.id)
    } else if (!command && event.altKey && (event.key === 'ArrowUp' || event.key === 'ArrowDown')) {
        const around = at.kind === 'section' ? layout.sectionsOf(tree.value) : at.kind === 'column' ? layout.columnsOf(at.section) : layout.blocksOf(at.column)
        const by = event.key === 'ArrowUp' ? -1 : 1
        event.preventDefault()
        act = around[around.findIndex((node) => node.id === at.node.id) + by] ? () => stepNode({ id: at.node.id, by }) : null
    } else if (!command && !event.altKey && !event.shiftKey && arrow) {
        const node = beside(at, event.key)
        act = node ? () => choose(node) : null
    } else if (!command && event.key === 'Enter' && at.kind !== 'block') {
        const inside = (at.kind === 'section' ? layout.columnsOf(at.section) : [at.column]).flatMap(layout.blocksOf)[0]
        act = inside ? () => choose(inside) : null
    }

    if (act) {
        event.preventDefault()
        act()
    }
}

defineExpose({ press, announce })

function setSetting({ id, name, value }) {
    const node = layout.locate(tree.value, id)?.node
    const type = props.types.find((item) => item.type === node?.type)

    emit('update:modelValue', type?.variantBy === name
        ? layout.setVariant(tree.value, props.version, id, name, value, [...type.fields, ...props.blockFields].map((field) => field.name))
        : layout.setSetting(tree.value, props.version, id, name, value))
}

function setScreenSetting({ id, name, value }) {
    emit('update:modelValue', layout.setScreenSetting(tree.value, props.version, id, screen.value, name, value))
}
</script>

<template>
    <TemplateChooser v-if="choosing" class="mb-4" :templates="templates" @empty="startEmpty" @chosen="startFrom" />
    <SectionPicker
        v-if="library.sections.length && !disabled"
        :show="picking"
        :library="library"
        :count="layout.sectionsOf(tree).length"
        :after="pickAfter"
        :room="maxSections - layout.sectionsOf(tree).length"
        @close="picking = false"
        @chosen="insertReady"
    />
    <div
        ref="root"
        class="grid items-start gap-4"
        :class="[phone ? 'pb-20' : '', canvas ? 'lg:grid-cols-[minmax(0,1fr)_19rem]' : slots.preview ? 'lg:grid-cols-[17rem_minmax(0,1fr)] xl:grid-cols-[17rem_minmax(0,1fr)_19rem]' : 'lg:grid-cols-2']"
        :data-view="canvas ? 'canvas' : 'outline'"
        dusk="builder-workspace"
    >
        <p class="sr-only" role="status" aria-live="polite" dusk="builder-announcement">{{ said }}</p>

        <div v-if="!canvas" class="min-w-0 space-y-4" :class="slots.preview ? 'lg:col-start-1 lg:row-start-1' : ''">
            <Palette v-if="!disabled" :types="types" :full="full" @add="addBlock" @drop="dropBlock" />
            <Outline
                :tree="tree"
                :selected="selected"
                :failed="failed"
                :drawn="drawn"
                :screen="screen"
                :type-label="typeLabel"
                :max-sections="maxSections"
                :max-columns="maxColumns"
                :max-blocks="maxBlocks"
                :disabled="disabled"
                @select="select"
                @step="stepNode"
                @remove="removeNode"
                @move="moveBlock"
                @add-section="addSection"
                @add-column="addColumn"
                :library="library.sections.length > 0"
                @library="picking = true"
            />
        </div>

        <div v-if="slots.preview" class="min-w-0" :class="canvas ? 'lg:col-start-1 lg:row-start-1' : 'lg:sticky lg:top-20 lg:col-start-2 lg:row-start-1 lg:row-span-2'">
            <div v-if="!phone" class="mb-3 flex flex-wrap items-center gap-2">
                <ScreenSwitcher v-model="screen" />
                <div v-if="canvas && !disabled" class="ml-auto flex flex-wrap gap-2">
                    <button type="button" :class="SMALL_BUTTON" :disabled="layout.sectionsOf(tree).length >= maxSections" data-control="add-section" dusk="canvas-add-section" @click="addSection">
                        <span aria-hidden="true">+</span> {{ t('fields.layout.add_section') }}
                    </button>
                    <button v-if="library.sections.length" type="button" :class="SMALL_BUTTON" :disabled="layout.sectionsOf(tree).length >= maxSections" data-control="library" dusk="canvas-add-ready-section" @click="picking = true">
                        <span aria-hidden="true">▦</span> {{ t('builder.sections.open') }}
                    </button>
                </div>
            </div>
            <p v-if="canvas && !layout.sectionsOf(tree).length" class="mb-3 rounded-md border border-dashed border-field bg-surface px-4 py-3 text-sm text-fg" dusk="canvas-empty">ⓘ {{ t('fields.layout.empty') }}</p>
            <slot name="preview" :type-label="typeLabel" :place-of="placeOf" :name-of="nameOf" :screen="screen" :canvas="canvas" :disabled="disabled" :set="setSetting" :types="types" :max-blocks="maxBlocks" :full="full" :add="addBlock" :drop="dropBlock" :move="moveBlock" :step="stepNode" />
        </div>

        <!-- On the canvas the settings stay beside the page, and scroll by themselves when there are many. -->
        <component
            :is="phone ? Sheet : 'div'"
            v-show="!phone || sheet === 'settings'"
            v-bind="phone ? { title: sheetTitle, name: 'settings' } : {}"
            class="min-w-0"
            :class="phone ? '' : canvas ? 'lg:sticky lg:top-20 lg:col-start-2 lg:row-start-1 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto lg:p-1' : slots.preview ? 'lg:col-start-1 lg:row-start-2 xl:col-start-3 xl:row-start-1' : ''"
            @close="close"
        >
            <ScreenSwitcher v-if="!slots.preview" v-model="screen" class="mb-3" />
            <Settings
                :tree="tree"
                :screen="screen"
                :screen-fields="screenFields"
                :selected="selected"
                :types="types"
                :section-fields="sectionFields"
                :column-fields="columnFields"
                :block-fields="blockFields"
                :type-label="typeLabel"
                :max-blocks="maxBlocks"
                :max-sections="maxSections"
                :canvas="canvas"
                :problem="selected && selected === failed ? problem : null"
                :disabled="disabled"
                @select="select"
                @step="stepNode"
                @copy="copyNode"
                @remove="removeNode"
                @arrange="arrange"
                @set="setSetting"
                @set-screen="setScreenSetting"
                @move="moveBlock"
            />
        </component>

        <Sheet v-if="phone && sheet && sheet !== 'settings'" :name="sheet" :title="sheetTitle" @close="close">
            <div v-if="sheet === 'add'" class="space-y-4" dusk="sheet-add">
                <div class="flex flex-wrap gap-2">
                    <button type="button" :class="SMALL_BUTTON" :disabled="layout.sectionsOf(tree).length >= maxSections" data-control="add-section" dusk="sheet-add-section" @click="addSection">
                        <span aria-hidden="true">+</span> {{ t('fields.layout.add_section') }}
                    </button>
                    <button v-if="library.sections.length" type="button" :class="SMALL_BUTTON" :disabled="layout.sectionsOf(tree).length >= maxSections" data-control="library" dusk="sheet-add-ready-section" @click="sheet = null; picking = true">
                        <span aria-hidden="true">▦</span> {{ t('builder.sections.open') }}
                    </button>
                </div>
                <Palette :types="types" :full="full" @add="addBlock" @drop="dropBlock" />
            </div>
            <Outline
                v-else-if="sheet === 'structure'"
                :tree="tree"
                :selected="selected"
                :failed="failed"
                :drawn="drawn"
                :screen="screen"
                :type-label="typeLabel"
                :max-sections="maxSections"
                :max-columns="maxColumns"
                :max-blocks="maxBlocks"
                :disabled="disabled"
                :library="false"
                @select="select"
                @step="stepNode"
                @remove="removeNode"
                @move="moveBlock"
                @add-section="addSection"
                @add-column="addColumn"
            />
            <ScreenSwitcher v-else v-model="screen" dusk="sheet-screens" />
        </Sheet>

        <!-- The tabs say what they open in words, and the one open has a tick and a thick border. -->
        <nav v-if="phone && !disabled" class="fixed inset-x-0 bottom-0 z-40 flex gap-1 border-t border-field bg-surface p-1.5" :aria-label="t('builder.phone.bar')" dusk="builder-bar">
            <button
                v-for="panel in PANELS"
                :key="panel.key"
                type="button"
                class="flex min-h-12 flex-1 flex-col items-center justify-center rounded-md border-2 px-1 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-focus"
                :class="sheet === panel.key ? 'border-accent bg-accent-soft text-accent-soft-fg' : 'border-transparent text-fg hover:bg-hover'"
                :aria-expanded="sheet === panel.key ? 'true' : 'false'"
                :data-control="`panel:${panel.key}`"
                :dusk="`bar-${panel.key}`"
                @click="toggle(panel.key)"
            >
                <span aria-hidden="true">{{ sheet === panel.key ? '✓' : panel.mark }}</span>
                {{ panel.label() }}
            </button>
        </nav>
    </div>
</template>

<style>
/* Where the dragged block will land: a dashed frame, not a colour alone. */
.builder-ghost {
    opacity: 0.6;
    outline: 2px dashed currentColor;
}

.builder-drag {
    cursor: grabbing;
    box-shadow: 0 6px 16px rgb(0 0 0 / 0.25);
}
</style>
