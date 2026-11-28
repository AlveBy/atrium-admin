<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed } from 'vue'
import AdminButton from '../UI/AdminButton.vue'

// The old addresses that redirect to a page
// (Atrium\Pages\Fields\OldAddressesField): the redirect manager's rows,
// edited on the page. A new array is emitted on every change.
defineOptions({ inheritAttrs: false })

const props = defineProps({
    name: { type: String, required: true },
    label: { type: String, default: '' },
    hint: { type: String, default: null },
    modelValue: { type: [Array, String], default: () => [] },
    statuses: { type: Array, default: () => [] },
    languages: { type: Array, default: () => [] },
    maxAddresses: { type: Number, required: true },
    canCreate: { type: Boolean, default: false },
    canUpdate: { type: Boolean, default: false },
    canDelete: { type: Boolean, default: false },
    error: { type: String, default: null },
})

const emit = defineEmits(['update:modelValue'])

const addresses = computed(() => (Array.isArray(props.modelValue) ? props.modelValue : []))
const readOnly = computed(() => !props.canCreate && !props.canUpdate && !props.canDelete)

// A row added on this form can be changed and taken back; for a saved one
// each needs its permission, and typing another address is one removed and one
// added.
const mayType = (address) => address.added || (props.canCreate && props.canDelete)
const mayChange = (address) => address.added || props.canUpdate
const mayRemove = (address) => address.added || props.canDelete

function set(index, changes) {
    emit('update:modelValue', addresses.value.map((address, at) => (at === index ? { ...address, ...changes } : address)))
}

const canAdd = computed(() => addresses.value.length < props.maxAddresses)

function add() {
    emit('update:modelValue', [...addresses.value, {
        source: '',
        status: props.statuses[0]?.value,
        language: props.languages[0]?.code,
        active: true,
        added: true,
    }])
}

function remove(index) {
    emit('update:modelValue', addresses.value.filter((address, at) => at !== index))
}

const input = 'w-full rounded-md border border-field bg-surface px-3 py-2 text-sm text-fg shadow-sm focus:border-focus focus:ring-focus disabled:bg-surface-alt'
</script>

<template>
    <div class="old-addresses-field space-y-3" data-old-addresses>
        <p class="text-sm font-medium text-fg">{{ label }}</p>

        <p v-if="readOnly" class="text-sm text-fg" data-old-addresses-read-only>{{ $t('fields.old_addresses.read_only') }}</p>
        <p v-if="!addresses.length" class="text-sm text-muted" data-old-addresses-empty>{{ $t('fields.old_addresses.empty') }}</p>

        <div
            v-for="(address, index) in addresses"
            :key="index"
            :data-old-address="index"
            class="grid items-end gap-3 rounded-md border border-line p-3 sm:grid-cols-2"
        >
            <label class="block text-sm text-fg sm:col-span-2">
                {{ $t('fields.old_addresses.source') }}
                <input type="text" maxlength="2048" :class="input" data-address-source :value="address.source" :disabled="!mayType(address)" :placeholder="$t('fields.old_addresses.source_placeholder')" @input="set(index, { source: $event.target.value })" />
            </label>

            <label class="block text-sm text-fg">
                {{ $t('fields.old_addresses.status') }}
                <select :class="input" data-address-status :value="address.status" :disabled="!mayChange(address)" @change="set(index, { status: Number($event.target.value) })">
                    <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                </select>
            </label>

            <label v-if="languages.length > 1" class="block text-sm text-fg">
                {{ $t('fields.old_addresses.language') }}
                <select :class="input" data-address-language :value="address.language" :disabled="!mayChange(address)" @change="set(index, { language: $event.target.value })">
                    <option v-for="language in languages" :key="language.code" :value="language.code">{{ language.name }}</option>
                </select>
            </label>

            <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-2">
                <label class="flex items-center gap-2 text-sm text-fg">
                    <input type="checkbox" class="h-4 w-4 rounded border-field text-accent focus:ring-focus" data-address-active :checked="address.active" :disabled="!mayChange(address)" @change="set(index, { active: $event.target.checked })" />
                    {{ $t('fields.old_addresses.active') }}
                </label>

                <AdminButton v-if="mayRemove(address)" type="button" variant="outline" size="sm" data-action="address-remove" @click="remove(index)">
                    {{ $t('fields.old_addresses.remove') }}
                </AdminButton>
            </div>
        </div>

        <AdminButton v-if="canCreate" type="button" variant="outline" size="sm" data-action="address-add" :disabled="!canAdd" @click="add">
            {{ $t('fields.old_addresses.add') }}
        </AdminButton>

        <p v-if="hint && !error" class="text-sm text-muted">{{ hint }}</p>
        <p v-if="error" class="text-sm text-danger" data-error>{{ error }}</p>
    </div>
</template>
