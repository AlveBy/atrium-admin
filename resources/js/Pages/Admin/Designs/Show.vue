<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/**
 * What installing a theme or a site template would do to the chosen site,
 * line by line, and the button that does it.
 */
import { computed, ref } from 'vue'
import { router, usePage, Head } from '@inertiajs/vue3'
import AdminButton from '@atrium/Components/Admin/UI/AdminButton.vue'
import AdminCard from '@atrium/Components/Admin/UI/AdminCard.vue'
import DesignCard from '@atrium/Components/Admin/Designs/DesignCard.vue'
import { label } from '@atrium/Support/labels'

const props = defineProps({
    kind: { type: String, required: true },
    design: { type: Object, required: true },
    plan: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const page = usePage()
const l = (key, params = {}) => label(props.labels, key, params)

const tables = computed(() => [
    { key: 'records', status: 'status', rows: props.plan.records },
    { key: 'settings', status: 'setting', rows: props.plan.settings },
].filter((table) => table.rows.length))

const blocked = computed(() => props.plan.missing.length > 0)
const installing = ref(false)

function install() {
    installing.value = true
    router.post(route('admin.designs.install', [props.kind, props.design.name]), { site_id: page.props.currentSite?.id }, {
        onFinish: () => { installing.value = false },
    })
}
</script>

<template>
    <Head :title="l('confirm_title', { title: design.label })" />
    <div class="mb-6">
        <h1 data-page-title="admin.designs.show" class="text-2xl font-bold text-fg">{{ l('confirm_title', { title: design.label }) }}</h1>
        <p data-site class="mt-1 text-sm text-muted">{{ l('site', { site: page.props.currentSite?.name }) }}</p>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-[20rem_1fr]">
        <DesignCard :design="design" :labels="labels" />

        <div class="min-w-0 space-y-6">
            <AdminCard v-if="plan.theme" :title="l('look')">
                <p data-look :data-status="plan.theme.status" class="text-sm text-fg">{{ l(`look_${plan.theme.status}`, { from: plan.theme.from, to: plan.theme.to }) }}</p>
            </AdminCard>

            <AdminCard v-for="table in tables" :key="table.key" :title="l(table.key)" no-padding>
                <div class="overflow-x-auto">
                    <table :data-plan="table.key" class="min-w-full text-sm">
                        <thead class="bg-surface-alt">
                            <tr>
                                <th class="px-4 py-2 text-left font-medium text-fg">{{ l('type') }}</th>
                                <th class="px-4 py-2 text-left font-medium text-fg">{{ l('name') }}</th>
                                <th class="px-4 py-2 text-left font-medium text-fg">{{ l('outcome') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr v-for="(row, index) in table.rows" :key="index" :data-status="row.status">
                                <td class="px-4 py-2 text-fg">{{ row.type }}</td>
                                <td class="px-4 py-2 break-words text-fg">{{ row.label }}</td>
                                <td class="px-4 py-2 text-fg" :class="['new', 'restore'].includes(row.status) ? 'font-semibold' : ''">{{ l(`${table.status}.${row.status}`) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </AdminCard>

            <p v-if="blocked" data-blocked role="alert" class="rounded border border-danger bg-danger-soft p-4 text-sm text-danger-soft-fg">{{ l('blocked', { modules: plan.missing.join(', ') }) }}</p>
            <p v-else-if="!plan.changes" data-nothing class="rounded border border-line bg-surface-alt p-4 text-sm text-fg">{{ l('nothing') }}</p>
            <p v-else data-promise class="text-sm text-muted">{{ l('nothing_overwritten') }}</p>

            <p v-if="page.props.errors?.install" data-error role="alert" class="rounded border border-danger bg-danger-soft p-4 text-sm text-danger-soft-fg">{{ page.props.errors.install }}</p>

            <div class="flex flex-wrap gap-2">
                <AdminButton data-action="install" :loading="installing" :disabled="blocked || !plan.changes" @click="install">{{ l('install') }}</AdminButton>
                <AdminButton variant="secondary" data-action="back" :href="route('admin.designs.index')">{{ l('back') }}</AdminButton>
            </div>
        </div>
    </div>
</template>
