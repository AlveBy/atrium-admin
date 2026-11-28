<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, inject, ref, watch } from 'vue'
import AdminButton from '../UI/AdminButton.vue'
import { t } from '@atrium/Support/i18n'

// A record's places in the site's menus (Atrium\Menus\Fields\MenuPlacesField):
// which menu, under which item, the title there and the order. A new array is
// emitted on every change.
defineOptions({ inheritAttrs: false })

const props = defineProps({
    name: { type: String, required: true },
    label: { type: String, default: '' },
    hint: { type: String, default: null },
    modelValue: { type: [Array, String], default: () => [] },
    menus: { type: Array, default: () => [] },
    maxDepth: { type: Number, required: true },
    maxPlaces: { type: Number, required: true },
    canEdit: { type: Boolean, default: false },
    error: { type: String, default: null },
})

const emit = defineEmits(['update:modelValue'])

const formData = inject('formData', ref({}))

const places = computed(() => (Array.isArray(props.modelValue) ? props.modelValue : []))

/** The record's name in a menu's language, else in whichever it has. */
function recordName(language) {
    const name = formData.value?.name

    if (name && typeof name === 'object') {
        return name[language] || Object.values(name).find(Boolean) || ''
    }

    return name || ''
}

const menuOf = (id) => props.menus.find((menu) => menu.id === id)
const itemsOf = (id) => menuOf(id)?.items || []

/** The menu's items in the order of its tree, each with its depth from 1. */
function tree(items, parent = null, depth = 1) {
    return items
        .filter((item) => item.parent === parent)
        .flatMap((item) => [{ ...item, depth }, ...(depth < props.maxDepth ? tree(items, item.id, depth + 1) : [])])
}

/** How many levels an item and what is below it take. */
function height(items, id, seen = 1) {
    const below = items.filter((item) => item.parent === id)

    return seen >= props.maxDepth || !below.length
        ? 1
        : 1 + Math.max(...below.map((item) => height(items, item.id, seen + 1)))
}

/** Where a place may hang: not on itself or below it, nor deeper than a menu goes. */
function parents(place) {
    const items = itemsOf(place.menu)
    const own = new Set(place.id ? [place.id, ...tree(items, place.id).map((item) => item.id)] : [])
    const levels = place.id ? height(items, place.id) : 1

    return tree(items).filter((item) => !own.has(item.id) && item.depth + levels <= props.maxDepth)
}

/** The other items beside a place, in the menu's order. */
const beside = (place) => itemsOf(place.menu).filter((item) => item.parent === place.parent && item.id !== place.id)

function positions(place) {
    const others = beside(place)
    const options = [{ value: 1, label: t('fields.menu_places.first') }]

    others.forEach((item, index) => options.push({
        value: index + 2,
        label: t('fields.menu_places.after', { title: item.title }),
    }))

    return options
}

function set(index, changes) {
    emit('update:modelValue', places.value.map((place, at) => (at === index ? { ...place, ...changes } : place)))
}

function chooseMenu(index, menu) {
    const changes = { menu, parent: null, position: null }

    if (places.value[index].follows) {
        changes.title = recordName(menuOf(menu)?.language)
    }

    set(index, changes)
}

const canAdd = computed(() => props.canEdit && props.menus.length > 0 && places.value.length < props.maxPlaces)

function add() {
    const menu = props.menus[0]

    // "follows": the title keeps up with the record's name until typed over.
    emit('update:modelValue', [...places.value, {
        id: null,
        menu: menu.id,
        parent: null,
        title: recordName(menu.language),
        position: null,
        follows: true,
    }])
}

function remove(index) {
    emit('update:modelValue', places.value.filter((place, at) => at !== index))
}

// Compared as text: the form's data is rebuilt on every change, this field's
// own included, and the name must be told apart from all that.
watch(() => JSON.stringify(formData.value?.name ?? null), () => {
    if (places.value.some((place) => place.follows)) {
        emit('update:modelValue', places.value.map((place) => (place.follows
            ? { ...place, title: recordName(menuOf(place.menu)?.language) }
            : place)))
    }
})

const number = (value) => (value === '' ? null : Number(value))
const input = 'w-full rounded-md border border-field bg-surface px-3 py-2 text-sm text-fg shadow-sm focus:border-focus focus:ring-focus disabled:bg-surface-alt'
</script>

<template>
    <div class="menu-places-field space-y-3" data-menu-places>
        <p class="text-sm font-medium text-fg">{{ label }}</p>

        <p v-if="!canEdit" class="text-sm text-fg" data-menu-places-read-only>{{ $t('fields.menu_places.read_only') }}</p>
        <p v-if="!menus.length" class="text-sm text-fg" data-menu-places-no-menus>{{ $t('fields.menu_places.no_menus') }}</p>
        <p v-else-if="!places.length" class="text-sm text-muted" data-menu-places-empty>{{ $t('fields.menu_places.empty') }}</p>

        <fieldset
            v-for="(place, index) in places"
            :key="index"
            :data-menu-place="index"
            :disabled="!canEdit"
            class="rounded-md border border-line p-3"
        >
            <legend class="px-1 text-sm font-medium text-fg">{{ $t('fields.menu_places.place', { number: index + 1 }) }}</legend>

            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block text-sm text-fg">
                    {{ $t('fields.menu_places.menu') }}
                    <select :class="input" data-place-menu :value="place.menu" @change="chooseMenu(index, Number($event.target.value))">
                        <option v-for="menu in menus" :key="menu.id" :value="menu.id">
                            {{ menu.language ? `${menu.name} (${menu.language})` : menu.name }}
                        </option>
                    </select>
                </label>

                <label class="block text-sm text-fg">
                    {{ $t('fields.menu_places.title') }}
                    <input type="text" maxlength="255" :class="input" data-place-title :value="place.title" @input="set(index, { title: $event.target.value, follows: false })" />
                </label>

                <label class="block text-sm text-fg">
                    {{ $t('fields.menu_places.parent') }}
                    <select :class="input" data-place-parent :value="place.parent ?? ''" @change="set(index, { parent: number($event.target.value), position: null })">
                        <option value="">{{ $t('fields.menu_places.top_level') }}</option>
                        <option v-for="item in parents(place)" :key="item.id" :value="item.id">
                            {{ '— '.repeat(item.depth - 1) }}{{ item.title }}
                        </option>
                    </select>
                </label>

                <label class="block text-sm text-fg">
                    {{ $t('fields.menu_places.position') }}
                    <select :class="input" data-place-position :value="place.position ?? ''" @change="set(index, { position: number($event.target.value) })">
                        <option v-if="place.position === null" value="">{{ $t('fields.menu_places.last') }}</option>
                        <option v-for="option in positions(place)" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                </label>
            </div>

            <div v-if="canEdit" class="mt-3">
                <AdminButton type="button" variant="outline" size="sm" data-action="place-remove" @click="remove(index)">
                    {{ $t('fields.menu_places.remove') }}
                </AdminButton>
            </div>
        </fieldset>

        <AdminButton v-if="canEdit && menus.length" type="button" variant="outline" size="sm" data-action="place-add" :disabled="!canAdd" @click="add">
            {{ $t('fields.menu_places.add') }}
        </AdminButton>

        <p v-if="hint && !error" class="text-sm text-muted">{{ hint }}</p>
        <p v-if="error" class="text-sm text-danger" data-error>{{ error }}</p>
    </div>
</template>
