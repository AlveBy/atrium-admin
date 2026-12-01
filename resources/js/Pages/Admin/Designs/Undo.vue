<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/**
 * What undoing an install would do to the chosen site, line by line, and the
 * button that does it.
 */
import { ref } from 'vue'
import { router, usePage, Head } from '@inertiajs/vue3'
import AdminButton from '@atrium/Components/Admin/UI/AdminButton.vue'
import AdminCard from '@atrium/Components/Admin/UI/AdminCard.vue'
import { label } from '@atrium/Support/labels'

const props = defineProps({
    install: { type: Object, required: true },
    plan: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const page = usePage()
const l = (key, params = {}) => label(props.labels, key, params)
const undoing = ref(false)

function undo() {
    undoing.value = true
    router.delete(route('admin.designs.undo', props.install.id), {
        onFinish: () => { undoing.value = false },
    })
}
</script>

<template>
    <Head :title="l('undo_title', { title: install.title })" />
    <div class="mb-6">
        <h1 data-page-title="admin.designs.removal" class="text-2xl font-bold text-fg">{{ l('undo_title', { title: install.title }) }}</h1>
        <p data-site class="mt-1 text-sm text-muted">{{ l('site', { site: page.props.currentSite?.name }) }}</p>
        <p class="mt-1 text-sm text-fg">{{ l('undo_intro') }}</p>
    </div>

    <div class="space-y-6">
        <AdminCard v-if="plan.theme" :title="l('look')">
            <p data-look :data-status="plan.theme.status" class="text-sm text-fg">{{ l(`look_${plan.theme.status}`, { from: plan.theme.from, to: plan.theme.to }) }}</p>
        </AdminCard>

        <AdminCard v-if="plan.records.length" :title="l('records')" no-padding>
            <div class="overflow-x-auto">
                <table data-plan="records" class="min-w-full text-sm">
                    <thead class="bg-surface-alt">
                        <tr>
                            <th class="px-4 py-2 text-left font-medium text-fg">{{ l('type') }}</th>
                            <th class="px-4 py-2 text-left font-medium text-fg">{{ l('name') }}</th>
                            <th class="px-4 py-2 text-left font-medium text-fg">{{ l('outcome') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="(row, index) in plan.records" :key="index" :data-status="row.status">
                            <td class="px-4 py-2 text-fg">{{ row.type }}</td>
                            <td class="px-4 py-2 break-words text-fg">{{ row.label }}</td>
                            <td class="px-4 py-2 text-fg">
                                {{ l(`removal.${row.status}`) }}
                                <span v-if="row.edited" data-edited class="ml-2 rounded border border-field px-1.5 py-0.5 text-xs font-semibold">{{ l('edited') }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AdminCard>

        <AdminCard v-if="plan.settings.length" :title="l('settings')" no-padding>
            <div class="overflow-x-auto">
                <table data-plan="settings" class="min-w-full text-sm">
                    <thead class="bg-surface-alt">
                        <tr>
                            <th class="px-4 py-2 text-left font-medium text-fg">{{ l('type') }}</th>
                            <th class="px-4 py-2 text-left font-medium text-fg">{{ l('name') }}</th>
                            <th class="px-4 py-2 text-left font-medium text-fg">{{ l('outcome') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="(row, index) in plan.settings" :key="index" :data-status="row.status">
                            <td class="px-4 py-2 text-fg">{{ row.type }}</td>
                            <td class="px-4 py-2 break-words text-fg">{{ row.label }}</td>
                            <td class="px-4 py-2 text-fg">{{ l(`setting_removal.${row.status}`) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AdminCard>

        <div class="flex flex-wrap gap-2">
            <AdminButton variant="danger" data-action="confirm-undo" :loading="undoing" @click="undo">{{ l('undo_confirm') }}</AdminButton>
            <AdminButton variant="secondary" data-action="back" :href="route('admin.designs.index')">{{ l('back') }}</AdminButton>
        </div>
    </div>
</template>
