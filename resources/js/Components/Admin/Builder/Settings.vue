<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, ref, watch } from 'vue'
import FormField from '../Fields/FormField.vue'
import ScreenSettings from './ScreenSettings.vue'
import Choices from './Choices.vue'
import { SMALL_BUTTON } from './classes'
import { ROWS, blocksOf, columnsOf, locate, merged, object, sectionsOf } from '../../../Support/layoutTree'
import { initialValue } from '../../../Support/contentLocale'
import { t } from '@atrium/Support/i18n'

/*
 * The settings of the selected node: the fields of a block's type and those
 * every block has, of a section or of a column, those of the chosen screen
 * width, and for a block the column it is in. On a tablet and a phone the settings of the width come
 * first, and what holds on every screen follows. A type may have further
 * fields for the value of one of its settings (the module of a list), and
 * fields of one `group` stand together under its name, folded away.
 *
 * Beside the canvas, where there is no structure, the panel also says where the
 * selected node sits and selects what is around it, lays the settings of the
 * layout out as switches, arranges the columns of a section, and copies and
 * deletes a section or a block.
 */
const props = defineProps({
    tree: { type: [Object, Array, String], default: null },
    selected: { type: String, default: null },
    types: { type: Array, required: true },
    sectionFields: { type: Array, required: true },
    columnFields: { type: Array, required: true },
    blockFields: { type: Array, required: true },
    screen: { type: String, required: true },
    screenFields: { type: Object, required: true },
    typeLabel: { type: Function, required: true },
    maxBlocks: { type: Number, required: true },
    maxSections: { type: Number, required: true },
    canvas: { type: Boolean, default: false },
    // What the server said about the selected node.
    problem: { type: String, default: null },
    disabled: { type: Boolean, default: false },
})

const emit = defineEmits(['set', 'set-screen', 'move', 'select', 'step', 'copy', 'remove', 'arrange'])

const found = computed(() => (props.selected ? locate(props.tree, props.selected) : null))
const type = computed(() => props.types.find((item) => item.type === found.value?.node.type))
const noErrors = {}

const perScreen = computed(() => props.screenFields[props.screen]?.[found.value?.kind] ?? [])
const narrow = computed(() => props.screen !== 'desktop')

const fields = computed(() => {
    if (found.value?.kind === 'section') return props.sectionFields

    if (found.value?.kind === 'column') {
        // A width the chosen screen sets is not also edited for the desktop.
        return props.columnFields.filter((field) => !perScreen.value.some((own) => own.name === field.name))
    }

    const block = type.value
    if (!block) return []

    // Nothing chosen is the variant "", for a type that has one.
    const chosen = object(found.value.node.settings)[block.variantBy] ?? ''
    const variant = Object.hasOwn(object(block.variants), chosen) ? block.variants[chosen] : []

    return [...block.fields, ...variant.map((field) => ({ ...field, variant: chosen })), ...props.blockFields]
})

/** A node's fields, under names of their own: two text blocks do not share inputs. */
const entries = computed(() => fields.value.map((field) => ({
    // Two choices may have a setting of one name: each has an input of its own.
    key: `${field.variant ?? ''}:${field.name}`,
    setting: field.name,
    group: field.attributes?.group ?? '',
    field: { ...field, name: `layout-${found.value.node.id}-${field.name}`, disabled: field.disabled || props.disabled },
    value: initialValue(field, object(found.value.node.settings)[field.name]),
})))

/** The fields of no group as they come, then each group with how many of its are set. */
const groups = computed(() => [...new Set(['', ...entries.value.map((entry) => entry.group)])].map((name) => {
    const own = entries.value.filter((entry) => entry.group === name)

    return { name, entries: own, set: own.filter((entry) => entry.value !== '' && entry.value !== null).length }
}))

const title = computed(() => {
    const at = found.value
    if (!at) return t('builder.settings')

    const place = { section: at.s + 1, column: (at.c ?? 0) + 1, block: (at.b ?? 0) + 1 }

    if (at.kind === 'block') return t('fields.layout.places.block', { ...place, type: props.typeLabel(at.node) })

    return t(`fields.layout.places.${at.kind}`, place)
})

/** What is around the selected node, outermost first. */
const around = computed(() => {
    const at = found.value
    if (!props.canvas || !at || at.kind === 'section') return []

    return [
        { id: at.section.id, label: t('fields.layout.section', { section: at.s + 1 }) },
        ...(at.kind === 'block' ? [{ id: at.column.id, label: t('fields.layout.column', { column: at.c + 1 }) }] : []),
    ]
})

/** The arrangements of columns for the selected section, and the one it has. */
const row = computed(() => {
    const at = found.value
    if (!props.canvas || at?.kind !== 'section') return null

    const spans = columnsOf(at.section).map((column) => object(column.settings).span ?? 12).join()

    return {
        current: Object.keys(ROWS).find((name) => ROWS[name].join() === spans) ?? '',
        field: {
            name: `layout-${at.node.id}-columns`,
            label: t('builder.panel.columns'),
            disabled: props.disabled,
            options: Object.entries(ROWS).map(([value, bars]) => ({
                value,
                bars,
                label: t(`builder.panel.rows.${value}`),
                disabled: merged(at.section, bars.length).length > props.maxBlocks,
            })),
        },
    }
})

/** Whether there is room for a copy of the selected node beside it. */
const roomForCopy = computed(() => (found.value?.kind === 'section'
    ? sectionsOf(props.tree).length < props.maxSections
    : blocksOf(found.value?.column).length < props.maxBlocks))

const acted = computed(() => props.canvas && !props.disabled && (found.value?.kind === 'section' || found.value?.kind === 'block'))

/** A short list of the layout's own is chosen with one press beside the canvas. */
const switched = (field) => props.canvas && found.value.kind !== 'block' && field.type === 'select'

/** Every column a block can go to. */
const places = computed(() => sectionsOf(props.tree).flatMap((section, s) => columnsOf(section).map((column, c) => ({
    id: column.id,
    label: t('fields.layout.places.column', { section: s + 1, column: c + 1 }),
    full: blocksOf(column).length >= props.maxBlocks,
}))))

const chosen = ref(null)

watch(() => [props.selected, found.value?.column?.id], () => { chosen.value = found.value?.column?.id ?? null }, { immediate: true })
</script>

<template>
    <section :aria-label="t('builder.settings')" dusk="layout-panel">
        <nav v-if="around.length" class="mb-1 flex flex-wrap items-center gap-1 text-sm text-muted" :aria-label="t('builder.panel.path')" dusk="layout-path">
            <template v-for="one in around" :key="one.id">
                <button type="button" class="rounded px-1 font-medium text-fg underline underline-offset-2 hover:bg-hover focus:outline-none focus:ring-2 focus:ring-focus" @click="emit('select', one.id)">{{ one.label }}</button>
                <span aria-hidden="true">›</span>
            </template>
        </nav>

        <h2 class="text-sm font-semibold text-fg" dusk="layout-panel-title">{{ title }}</h2>

        <p v-if="!found" class="mt-2 text-sm text-muted">{{ t('builder.nothing_selected') }}</p>

        <template v-else>
            <p v-if="problem" role="alert" class="mt-2 rounded-md border-2 border-danger bg-danger-soft px-3 py-2 text-sm font-medium text-danger-soft-fg" dusk="layout-panel-problem">⚠ {{ problem }}</p>

            <p v-if="found.kind === 'block' && !type" class="mt-2 text-sm font-medium text-danger" dusk="layout-block-unknown">
                ⚠ {{ t('fields.layout.unknown', { type: found.node.type }) }}
            </p>

            <!-- Keyed by the node: an editor of text starts anew for each. -->
            <div :key="found.node.id" class="mt-3 flex flex-col gap-5">
                <div v-if="row" dusk="layout-columns">
                    <Choices
                        :field="row.field"
                        :model-value="row.current"
                        @update:model-value="emit('arrange', { id: found.node.id, spans: ROWS[$event] })"
                    />
                    <p class="mt-1 text-sm text-muted">{{ t('builder.panel.columns_hint') }}</p>
                </div>

                <ScreenSettings
                    v-if="narrow && perScreen.length"
                    :node="found.node"
                    :screen="screen"
                    :fields="perScreen"
                    :canvas="canvas"
                    :disabled="disabled"
                    @set="emit('set-screen', $event)"
                />

                <div v-if="entries.length" class="space-y-4">
                    <h3 v-if="narrow" class="text-sm font-semibold text-fg">{{ t('builder.screens.every') }}</h3>
                    <component
                        :is="group.name ? 'details' : 'div'"
                        v-for="group in groups"
                        :key="group.name"
                        class="space-y-4"
                        :class="{ 'rounded-md border border-field px-3 py-2': group.name }"
                        :dusk="group.name ? 'layout-setting-group' : undefined"
                    >
                        <summary v-if="group.name" class="cursor-pointer rounded text-sm font-semibold text-fg focus:outline-none focus-visible:ring-2 focus-visible:ring-focus">
                            {{ group.set ? `${group.name} (${group.set})` : group.name }}
                        </summary>
                        <div v-for="entry in group.entries" :key="entry.key" :dusk="`layout-setting-${entry.setting}`">
                            <Choices
                                v-if="switched(entry.field)"
                                :field="entry.field"
                                :model-value="entry.value"
                                @update:model-value="emit('set', { id: found.node.id, name: entry.setting, value: $event })"
                            />
                            <FormField
                                v-else
                                :field="entry.field"
                                :model-value="entry.value"
                                :errors="noErrors"
                                @update:model-value="emit('set', { id: found.node.id, name: entry.setting, value: $event })"
                            />
                        </div>
                    </component>
                </div>

                <ScreenSettings
                    v-if="!narrow && perScreen.length"
                    :node="found.node"
                    :screen="screen"
                    :fields="perScreen"
                    :canvas="canvas"
                    :disabled="disabled"
                    @set="emit('set-screen', $event)"
                />
            </div>

            <div v-if="found.kind === 'block' && !disabled && places.length > 1" class="mt-5 border-t border-line pt-3">
                <label class="block text-sm font-medium text-fg" :for="`move-${found.node.id}`">{{ t('builder.move_to') }}</label>
                <div class="mt-1 flex flex-wrap gap-2">
                    <select :id="`move-${found.node.id}`" v-model="chosen" class="min-w-0 flex-1 rounded-md border border-field bg-surface px-3 py-1.5 text-sm text-fg focus:border-focus focus:ring-focus" dusk="layout-move-to">
                        <option v-for="place in places" :key="place.id" :value="place.id" :disabled="place.full && place.id !== found.column.id">{{ place.label }}</option>
                    </select>
                    <button type="button" :class="SMALL_BUTTON" :disabled="chosen === found.column.id" dusk="layout-move" @click="emit('move', { id: found.node.id, column: chosen })">
                        {{ t('builder.move') }}
                    </button>
                </div>
            </div>

            <div v-if="acted" role="group" class="mt-5 flex flex-wrap gap-2 border-t border-line pt-3" :aria-label="t('builder.panel.actions')" dusk="layout-actions">
                <!-- A block steps up and down with the buttons above the page. -->
                <template v-if="found.kind === 'section'">
                    <button type="button" :class="SMALL_BUTTON" :disabled="found.s === 0" :data-control="`up:${found.node.id}`" dusk="panel-up" @click="emit('step', { id: found.node.id, by: -1 })">
                        <span aria-hidden="true">↑</span> {{ t('fields.layout.move_up') }}
                    </button>
                    <button type="button" :class="SMALL_BUTTON" :disabled="found.s === sectionsOf(tree).length - 1" :data-control="`down:${found.node.id}`" dusk="panel-down" @click="emit('step', { id: found.node.id, by: 1 })">
                        <span aria-hidden="true">↓</span> {{ t('fields.layout.move_down') }}
                    </button>
                </template>
                <button type="button" :class="SMALL_BUTTON" :disabled="!roomForCopy" dusk="panel-copy" @click="emit('copy', found.node.id)">
                    <span aria-hidden="true">⧉</span> {{ t('builder.panel.copy') }}
                </button>
                <button type="button" class="inline-flex items-center gap-1 rounded-md border border-danger bg-surface px-2.5 py-1.5 text-sm font-medium text-danger hover:bg-danger-soft focus:outline-none focus:ring-2 focus:ring-focus" dusk="panel-delete" @click="emit('remove', found.node.id)">
                    <span aria-hidden="true">✕</span> {{ t('common.delete') }}
                </button>
            </div>
        </template>
    </section>
</template>
