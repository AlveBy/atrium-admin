<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { ref, useId } from 'vue'
import { ajaxHeaders, responseErrorMessage } from '../../../Support/csrf'
import { t } from '@atrium/Support/i18n'

/*
 * What an empty page starts with: nothing, or a copy of a landing template.
 * The server makes the copy; what is emitted is the page's own tree.
 */
defineProps({
    // [{ template, name, description, picture }]
    templates: { type: Array, required: true },
})

const emit = defineEmits(['empty', 'chosen'])

const heading = useId()
// The template being copied.
const busy = ref(null)
const problem = ref('')

async function choose({ template, name }) {
    busy.value = template
    problem.value = ''

    try {
        const response = await fetch(route('admin.site-builder.template'), {
            method: 'POST',
            headers: ajaxHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ template }),
        })

        if (response.ok) {
            emit('chosen', { tree: (await response.json()).tree, name })
        } else {
            problem.value = await responseErrorMessage(response, t('builder.failed'))
        }
    } catch {
        problem.value = t('builder.failed')
    } finally {
        busy.value = null
    }
}

const card = 'flex h-full w-full flex-col gap-2 break-words rounded-md border border-field bg-surface p-2 text-left hover:border-accent focus:outline-none focus:ring-2 focus:ring-focus disabled:cursor-wait disabled:opacity-60'
</script>

<template>
    <section class="rounded-md border border-field bg-surface-alt p-4" :aria-labelledby="heading" dusk="builder-templates">
        <h2 :id="heading" class="text-base font-semibold text-fg">{{ t('builder.templates.title') }}</h2>
        <p class="mt-1 text-sm text-muted">{{ t('builder.templates.hint') }}</p>
        <p v-if="problem" class="mt-3 rounded-md border-2 border-danger bg-danger-soft px-3 py-2 text-sm font-medium text-danger-soft-fg" role="alert" dusk="builder-template-problem">⚠ {{ problem }}</p>
        <p class="sr-only" role="status">{{ busy === null ? '' : t('builder.templates.copying') }}</p>

        <ul class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-[repeat(auto-fill,minmax(11rem,1fr))]">
            <li>
                <button type="button" :class="card" :disabled="busy !== null" dusk="builder-template-empty" @click="emit('empty')">
                    <span class="flex aspect-[4/3] w-full items-center justify-center rounded border-2 border-dashed border-field text-3xl text-muted" aria-hidden="true">+</span>
                    <span class="text-sm font-semibold text-fg">{{ t('builder.templates.empty') }}</span>
                    <span class="text-xs text-muted">{{ t('builder.templates.empty_hint') }}</span>
                </button>
            </li>
            <li v-for="item in templates" :key="item.template">
                <button type="button" :class="card" :disabled="busy !== null" :dusk="`builder-template-${item.template}`" @click="choose(item)">
                    <img :src="item.picture" alt="" class="aspect-[4/3] w-full rounded border border-line object-cover object-top">
                    <span class="text-sm font-semibold text-fg">{{ item.name }}</span>
                    <span v-if="busy === item.template" class="text-xs font-medium text-fg">… {{ t('builder.templates.copying') }}</span>
                    <span v-else-if="item.description" class="text-xs text-muted">{{ item.description }}</span>
                </button>
            </li>
        </ul>
    </section>
</template>
