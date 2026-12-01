<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/**
 * The "Themes and templates" screen of alveby/atrium-theme: what installed
 * packages offer for the chosen site, and what was installed on it from here,
 * with its undo.
 *
 * The module's strings come in the `labels` prop (they are not in the panel's
 * own dictionary).
 */
import { computed } from 'vue'
import { usePage, Head } from '@inertiajs/vue3'
import AdminButton from '@atrium/Components/Admin/UI/AdminButton.vue'
import AdminCard from '@atrium/Components/Admin/UI/AdminCard.vue'
import DesignCard from '@atrium/Components/Admin/Designs/DesignCard.vue'
import { label } from '@atrium/Support/labels'

const props = defineProps({
    themes: { type: Array, required: true },
    templates: { type: Array, required: true },
    installs: { type: Array, required: true },
    labels: { type: Object, required: true },
})

const page = usePage()
const locale = computed(() => String(page.props.locale || 'en').replace('_', '-'))
const l = (key, params = {}) => label(props.labels, key, params)

function date(iso) {
    return iso ? new Date(iso).toLocaleString(locale.value, { dateStyle: 'medium', timeStyle: 'short' }) : ''
}
</script>

<template>
    <Head :title="l('title')" />
    <div class="mb-6">
        <h1 data-page-title="admin.designs" class="text-2xl font-bold text-fg">{{ l('title') }}</h1>
        <p class="mt-1 text-sm text-muted">{{ l('intro', { site: page.props.currentSite?.name }) }}</p>
    </div>

    <section data-section="themes">
        <h2 class="text-lg font-semibold text-fg">{{ l('themes') }}</h2>
        <div class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <DesignCard v-for="theme in themes" :key="theme.name" :data-skin="theme.name" :design="theme" :labels="labels">
                <span v-if="theme.inUse" data-in-use class="rounded border border-field px-2 py-1 text-sm font-semibold text-fg">
                    <span aria-hidden="true">✓ </span>{{ l('in_use') }}
                </span>
                <AdminButton v-else data-action="see" :href="route('admin.designs.show', ['theme', theme.name])">{{ l('see') }}</AdminButton>
            </DesignCard>
        </div>
    </section>

    <section data-section="templates" class="mt-8">
        <h2 class="text-lg font-semibold text-fg">{{ l('templates') }}</h2>
        <p v-if="!templates.length" data-empty class="mt-3 text-sm text-muted">{{ l('no_templates') }}</p>
        <div v-else class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <DesignCard v-for="template in templates" :key="template.name" :data-template="template.name" :design="template" :labels="labels">
                <AdminButton data-action="see" :href="route('admin.designs.show', ['template', template.name])">{{ l('see') }}</AdminButton>
                <span v-if="template.added" data-added class="rounded border border-field px-2 py-1 text-sm font-semibold text-fg">
                    <span aria-hidden="true">✓ </span>{{ l('added') }}
                </span>
            </DesignCard>
        </div>
    </section>

    <section data-section="history" class="mt-8">
        <AdminCard :title="l('history')" no-padding>
            <p v-if="!installs.length" data-empty class="p-6 text-sm text-muted">{{ l('history_empty') }}</p>
            <div v-else class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-surface-alt">
                        <tr>
                            <th class="px-4 py-2 text-left font-medium text-fg">{{ l('name') }}</th>
                            <th class="px-4 py-2 text-left font-medium text-fg">{{ l('kind') }}</th>
                            <th class="px-4 py-2 text-left font-medium text-fg">{{ l('date') }}</th>
                            <th class="px-4 py-2 text-left font-medium text-fg">{{ l('by') }}</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="install in installs" :key="install.id" :data-install="install.id">
                            <td class="px-4 py-2 font-medium text-fg">{{ install.title }}</td>
                            <td class="px-4 py-2 text-fg">{{ l(`kind_${install.kind}`) }}</td>
                            <td class="px-4 py-2 whitespace-nowrap text-fg">{{ date(install.date) }}</td>
                            <td class="px-4 py-2 text-fg">{{ install.by ?? '—' }}</td>
                            <td class="px-4 py-2 text-right">
                                <AdminButton size="sm" variant="outline" data-action="undo" :href="route('admin.designs.removal', install.id)">{{ l('undo') }}</AdminButton>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AdminCard>
    </section>
</template>
