<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, inject, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'

/*
 * The module a form also writes its submissions into
 * (Atrium\Forms\Fields\FormTargetField, whose texts come with it), and for
 * each field of the module the form field that fills it. A new value is
 * emitted on every change, null for no module.
 */
defineOptions({ inheritAttrs: false })

const props = defineProps({
    name: { type: String, required: true },
    label: { type: String, default: '' },
    hint: { type: String, default: null },
    modelValue: { type: [Object, String], default: null },
    modules: { type: Object, required: true },
    texts: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
    error: { type: String, default: null },
})

const emit = defineEmits(['update:modelValue'])

const page = usePage()
const formData = inject('formData', ref({}))
const defaultLocale = computed(() => ((page.props.contentLocales || []).find((language) => language.default) || {}).code || 'en')

const chosen = computed(() => props.modelValue?.module || '')
// A mapping with nothing in it arrives from the server as a list.
const mapping = computed(() => {
    const fields = props.modelValue?.fields

    return fields && !Array.isArray(fields) ? fields : {}
})
const moduleFields = computed(() => props.modules[chosen.value]?.fields || [])
const formFields = computed(() => (Array.isArray(formData.value?.builder) ? formData.value.builder : []))

function title(item) {
    const text = item.label && typeof item.label === 'object'
        ? item.label[defaultLocale.value] || Object.values(item.label).find(Boolean)
        : item.label

    return text ? `${text} (${item.name})` : item.name
}

/** The form fields that can fill a module field. */
function choices(field) {
    const fitting = formFields.value
        .filter((item) => field.types.includes(item.type))
        .map((item) => ({ value: item.name, label: title(item) }))
    const picked = mapping.value[field.name]

    // A field renamed, removed or retyped since stays in sight: the server
    // says what is wrong with it.
    return picked && !fitting.some((item) => item.value === picked) ? [...fitting, { value: picked, label: picked }] : fitting
}

function chooseModule(module) {
    emit('update:modelValue', module ? { module, fields: {} } : null)
}

function map(name, code) {
    const fields = { ...mapping.value }

    if (code) {
        fields[name] = code
    } else {
        delete fields[name]
    }

    emit('update:modelValue', { module: chosen.value, fields })
}

const input = 'w-full px-3 py-2 border border-field rounded-md bg-surface text-fg focus:ring-focus focus:border-focus disabled:opacity-60'
</script>

<template>
    <div class="form-target space-y-3" :data-form-target="name">
        <label class="block text-sm font-medium text-fg">
            {{ label }}
            <select class="mt-1 font-normal" :class="input" data-target-module :value="chosen" :disabled="disabled" @change="chooseModule($event.target.value)">
                <option value="">{{ texts.none }}</option>
                <option v-for="(module, key) in modules" :key="key" :value="key">{{ module.label }}</option>
                <option v-if="chosen && !modules[chosen]" :value="chosen">{{ chosen }}</option>
            </select>
        </label>

        <fieldset v-if="moduleFields.length" class="rounded-md border border-line p-3 space-y-2">
            <legend class="px-1 text-sm font-medium text-fg">{{ texts.module_field }} ← {{ texts.form_field }}</legend>
            <p class="text-sm text-muted">{{ texts.note }}</p>
            <label
                v-for="field in moduleFields"
                :key="`${chosen}.${field.name}`"
                class="grid gap-1 sm:grid-cols-2 sm:items-center sm:gap-3 text-sm text-fg"
                :data-target-field="field.name"
            >
                <span>{{ field.label }}<span v-if="field.needed"> ({{ texts.needed }})</span></span>
                <select :class="input" :value="mapping[field.name] || ''" :disabled="disabled" @change="map(field.name, $event.target.value)">
                    <option value="">{{ texts.not_filled }}</option>
                    <option v-for="item in choices(field)" :key="item.value" :value="item.value">{{ item.label }}</option>
                </select>
            </label>
        </fieldset>

        <p v-if="hint && !error" class="text-sm text-muted">{{ hint }}</p>
        <p v-if="error" class="text-sm text-danger" role="alert" data-error>{{ error }}</p>
    </div>
</template>
