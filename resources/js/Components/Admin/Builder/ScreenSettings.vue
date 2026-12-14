<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed } from 'vue'
import FormField from '../Fields/FormField.vue'
import Choices from './Choices.vue'
import { inheritedOn, object } from '../../../Support/layoutTree'
import { t } from '@atrium/Support/i18n'

/*
 * What a node has on one screen width. A setting left empty follows the wider
 * screen, and says what that gives.
 */
const props = defineProps({
    node: { type: Object, required: true },
    screen: { type: String, required: true },
    fields: { type: Array, required: true },
    // Beside the canvas a short list is chosen with one press.
    canvas: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
})

const emit = defineEmits(['set'])

const noErrors = {}

function emptyText(field) {
    const value = inheritedOn(props.node, props.screen, field.name)

    if (value === null) return t('builder.screens.as_structure')

    return t('builder.screens.inherit', { value: field.options?.find((option) => option.value === value)?.label ?? value })
}

const entries = computed(() => props.fields.map((field) => ({
    setting: field.name,
    field: {
        ...field,
        name: `layout-${props.node.id}-${props.screen}-${field.name}`,
        disabled: field.disabled || props.disabled,
        placeholder: emptyText(field),
        hint: field.name === 'order' ? t('builder.screens.order_hint') : null,
    },
    value: object(object(props.node.screens)[props.screen])[field.name] ?? '',
})))
</script>

<template>
    <fieldset class="rounded-md border border-field p-3" dusk="layout-screen-settings" :data-screen="screen">
        <legend class="px-1 text-sm font-semibold text-fg">{{ t(`builder.screens.on.${screen}`) }}</legend>
        <p class="text-sm text-muted">{{ t(`builder.screens.hint.${screen}`) }}</p>

        <!-- Keyed by the screen: an input never carries a value to another one. -->
        <div :key="screen" class="mt-3 space-y-4">
            <div v-for="entry in entries" :key="entry.field.name" :dusk="`layout-screen-${entry.setting}`">
                <!-- "Not set" is a choice of its own: the node then follows the wider screen. -->
                <Choices
                    v-if="canvas && entry.field.type === 'select'"
                    :field="entry.field"
                    :model-value="entry.value"
                    :unset="entry.field.placeholder"
                    @update:model-value="emit('set', { id: node.id, name: entry.setting, value: $event })"
                />
                <FormField
                    v-else
                    :field="entry.field"
                    :model-value="entry.value"
                    :errors="noErrors"
                    @update:model-value="emit('set', { id: node.id, name: entry.setting, value: $event })"
                />
            </div>
        </div>
    </fieldset>
</template>
