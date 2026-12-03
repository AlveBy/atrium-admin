<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, ref, useId, watch } from 'vue'
import AdminModal from '../UI/AdminModal.vue'
import { ajaxHeaders, responseErrorMessage } from '../../../Support/csrf'
import { t, tc } from '@atrium/Support/i18n'

/*
 * The section library: ready sections by category, with their pictures and a
 * search. The one chosen is copied by the server into ordinary sections and
 * blocks, which are emitted with the place they go to: after the section
 * chosen under "Put it", at the top, or at the end.
 */
const props = defineProps({
    show: { type: Boolean, default: false },
    // { categories: [{ category, name }], sections: [{ section, category, name, description, picture }] }
    library: { type: Object, required: true },
    // How many sections the page has, and after which one (an index, -1 for the top) the new ones go at first.
    count: { type: Number, required: true },
    after: { type: Number, required: true },
    // How many more sections the page takes.
    room: { type: Number, required: true },
})

const emit = defineEmits(['close', 'chosen'])

const ids = { search: useId(), where: useId(), categories: useId() }
const query = ref('')
// The key of the category shown, '' for all of them.
const category = ref('')
const where = ref(props.after)
// The section being copied.
const busy = ref(null)
const problem = ref('')

watch(() => props.show, (show) => {
    if (show) {
        where.value = props.after
        problem.value = ''
    }
})

/** Lower case, without accents: "Équipe" is found by "equipe". */
const plain = (text) => text.toLocaleLowerCase().normalize('NFKD').replace(/\p{M}/gu, '')

const categoryName = (key) => props.library.categories.find((item) => item.category === key)?.name ?? ''
const inCategory = (key) => props.library.sections.filter((item) => item.category === key).length

const shown = computed(() => {
    const words = plain(query.value).split(/\s+/).filter(Boolean)

    return props.library.sections.filter((item) => (category.value === '' || item.category === category.value)
        && words.every((word) => plain(`${item.name} ${item.description} ${categoryName(item.category)}`).includes(word)))
})

const places = computed(() => [
    { value: -1, label: t('builder.sections.top') },
    ...Array.from({ length: props.count }, (_, index) => ({
        value: index,
        label: index === props.count - 1 ? t('builder.sections.end') : t('builder.sections.after', { number: index + 1 }),
    })),
])

async function choose({ section, name }) {
    busy.value = section
    problem.value = ''

    try {
        const response = await fetch(route('admin.site-builder.section'), {
            method: 'POST',
            headers: ajaxHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ section }),
        })

        if (!response.ok) {
            problem.value = await responseErrorMessage(response, t('builder.failed'))
        } else {
            const { sections } = await response.json()

            if (sections.length > props.room) {
                problem.value = t('builder.sections.full')
            } else {
                emit('chosen', { sections, name, index: where.value + 1 })
            }
        }
    } catch {
        problem.value = t('builder.failed')
    } finally {
        busy.value = null
    }
}

// Pressed: a thick border and a mark, not a colour alone.
const tab = (pressed) => ['flex w-full items-center justify-between gap-2 rounded-md px-2.5 py-1.5 text-left text-sm text-fg hover:bg-hover focus:outline-none focus:ring-2 focus:ring-focus', pressed ? 'border-2 border-accent font-semibold' : 'border border-transparent']
const card = 'flex h-full w-full flex-col gap-1.5 break-words rounded-md border border-field bg-surface p-2 text-left hover:border-accent focus:outline-none focus:ring-2 focus:ring-focus disabled:cursor-wait disabled:opacity-60'
</script>

<template>
    <AdminModal :show="show" :title="t('builder.sections.title')" max-width="5xl" @close="emit('close')">
        <div dusk="builder-sections">
            <p class="text-sm text-muted">{{ t('builder.sections.hint') }}</p>

            <div class="mt-3 flex flex-wrap items-end gap-3">
                <div class="min-w-48 flex-1">
                    <label :for="ids.search" class="block text-sm font-medium text-fg">{{ t('builder.sections.search') }}</label>
                    <input :id="ids.search" v-model="query" type="search" data-autofocus class="mt-1 block w-full rounded-md border border-field bg-surface px-3 py-2 text-sm text-fg focus:outline-none focus:ring-2 focus:ring-focus" dusk="builder-sections-search">
                </div>
                <div v-if="count" class="min-w-48">
                    <label :for="ids.where" class="block text-sm font-medium text-fg">{{ t('builder.sections.where') }}</label>
                    <select :id="ids.where" v-model="where" class="mt-1 block w-full rounded-md border border-field bg-surface px-3 py-2 text-sm text-fg focus:outline-none focus:ring-2 focus:ring-focus" dusk="builder-sections-where">
                        <option v-for="place in places" :key="place.value" :value="place.value">{{ place.label }}</option>
                    </select>
                </div>
            </div>

            <p v-if="problem" class="mt-3 rounded-md border-2 border-danger bg-danger-soft px-3 py-2 text-sm font-medium text-danger-soft-fg" role="alert" dusk="builder-sections-problem">⚠ {{ problem }}</p>
            <p v-else-if="room < 1" class="mt-3 text-sm font-medium text-fg" dusk="builder-sections-full">⚠ {{ t('builder.sections.full') }}</p>

            <div class="mt-4 grid gap-4 md:grid-cols-[12rem_minmax(0,1fr)]">
                <nav :aria-labelledby="ids.categories">
                    <h3 :id="ids.categories" class="sr-only">{{ t('builder.sections.categories') }}</h3>
                    <ul class="flex gap-1 overflow-x-auto pb-1 md:flex-col md:overflow-visible">
                        <li class="shrink-0">
                            <button type="button" :class="tab(category === '')" :aria-pressed="category === '' ? 'true' : 'false'" dusk="builder-sections-category-all" @click="category = ''">
                                <span><span v-if="category === ''" aria-hidden="true">▸ </span>{{ t('builder.sections.all') }}</span>
                                <span class="text-xs text-muted">{{ library.sections.length }}</span>
                            </button>
                        </li>
                        <li v-for="item in library.categories" :key="item.category" class="shrink-0">
                            <button type="button" :class="tab(category === item.category)" :aria-pressed="category === item.category ? 'true' : 'false'" :dusk="`builder-sections-category-${item.category}`" @click="category = item.category">
                                <span><span v-if="category === item.category" aria-hidden="true">▸ </span>{{ item.name }}</span>
                                <span class="text-xs text-muted">{{ inCategory(item.category) }}</span>
                            </button>
                        </li>
                    </ul>
                </nav>

                <div class="min-w-0">
                    <p class="sr-only" role="status">{{ busy === null ? tc('builder.sections.found', shown.length) : t('builder.sections.copying') }}</p>
                    <ul v-if="shown.length" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <li v-for="item in shown" :key="item.section">
                            <button type="button" :class="card" :disabled="busy !== null || room < 1" :dusk="`builder-section-${item.section}`" @click="choose(item)">
                                <img :src="item.picture" alt="" class="aspect-[4/3] w-full rounded border border-line bg-surface-alt object-contain">
                                <span class="text-sm font-semibold text-fg">{{ item.name }}</span>
                                <span v-if="category === ''" class="text-xs font-medium text-fg">{{ categoryName(item.category) }}</span>
                                <span v-if="busy === item.section" class="text-xs font-medium text-fg">… {{ t('builder.sections.copying') }}</span>
                                <span v-else-if="item.description" class="text-xs text-muted">{{ item.description }}</span>
                            </button>
                        </li>
                    </ul>
                    <p v-else class="rounded-md border-2 border-dashed border-field p-4 text-sm text-fg" dusk="builder-sections-nothing">{{ t('builder.sections.nothing') }}</p>
                </div>
            </div>
        </div>
    </AdminModal>
</template>
