<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/**
 * "First steps" tile: what a new site still needs, each step with the screen
 * where it is done. A done step says so in words and with a tick, never by
 * colour alone. "Hide tips" puts the tile away in this browser for this site.
 */
import { computed, ref } from 'vue'
import AdminButton from '../UI/AdminButton.vue'

const props = defineProps({
    title: { type: String, default: '' },
    data: { type: Object, required: true },
})

const storageKey = computed(() => `atrium.first-steps.hidden.${props.data.site}`)

const readHidden = () => {
    try {
        return localStorage.getItem(storageKey.value) === '1'
    } catch {
        return false
    }
}

const hidden = ref(readHidden())

const hide = () => {
    try {
        localStorage.setItem(storageKey.value, '1')
    } catch {
        // Private mode or a full storage: the tile goes away until the next visit.
    }
    hidden.value = true
}

const total = computed(() => props.data.steps.length)
const left = computed(() => total.value - props.data.done)
const percent = computed(() => Math.round((props.data.done / total.value) * 100))
</script>

<template>
    <section
        v-if="!hidden"
        class="grid overflow-hidden rounded-lg border border-line bg-surface shadow md:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]"
        data-gadget="first-steps"
        :aria-label="title"
    >
        <div class="flex flex-col gap-2 border-b border-line p-5 md:border-b-0 md:border-r">
            <span class="inline-flex items-center gap-1.5 self-start rounded-full bg-accent-soft px-2.5 py-0.5 text-xs font-semibold text-accent-soft-fg" data-first-steps-count>
                <svg class="h-3.5 w-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z" />
                </svg>
                {{ $t('dashboard.first_steps.count', { title, done: data.done, total }) }}
            </span>
            <h2 class="text-xl font-semibold text-fg">{{ $tc('dashboard.first_steps.left', left) }}</h2>
            <p class="text-sm text-muted">{{ $t('dashboard.first_steps.lead') }}</p>
            <div
                class="mt-2 h-2 overflow-hidden rounded-full bg-off"
                role="progressbar"
                :aria-valuenow="data.done"
                aria-valuemin="0"
                :aria-valuemax="total"
                :aria-label="$t('dashboard.first_steps.progress', { done: data.done, total })"
                data-first-steps-progress
            >
                <div class="h-full bg-accent" :style="{ width: `${percent}%` }" />
            </div>
            <div class="mt-auto pt-3">
                <AdminButton variant="outline" size="sm" data-action="hide-first-steps" @click="hide">
                    {{ $t('dashboard.first_steps.hide') }}
                </AdminButton>
            </div>
        </div>

        <ul class="divide-y divide-line px-5 py-2">
            <li
                v-for="step in data.steps"
                :key="step.key"
                class="flex items-center gap-3 py-3"
                :data-step="step.key"
                :data-step-state="step.done ? 'done' : 'todo'"
            >
                <!-- Done: a tick in a filled circle. To do: an empty dashed one. -->
                <span v-if="step.done" class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-success-soft text-success-soft-fg">
                    <svg class="h-3.5 w-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m5 12 5 5 9-10" />
                    </svg>
                </span>
                <span v-else class="h-6 w-6 shrink-0 rounded-full border-2 border-dashed border-field" aria-hidden="true" />

                <div class="flex min-w-0 flex-1 flex-col">
                    <span v-if="step.done" class="text-sm text-muted line-through">{{ step.label }}</span>
                    <span v-else class="text-sm font-medium text-fg">{{ step.label }}</span>
                    <span class="text-xs text-muted">{{ step.done ? $t('dashboard.first_steps.done') : step.where }}</span>
                </div>

                <AdminButton
                    v-if="!step.done"
                    :href="step.url"
                    variant="secondary"
                    size="sm"
                    data-action="do-step"
                    :aria-label="$t('dashboard.first_steps.do_step', { step: step.label })"
                >
                    {{ $t('dashboard.first_steps.do') }}
                </AdminButton>
            </li>
        </ul>
    </section>
</template>
