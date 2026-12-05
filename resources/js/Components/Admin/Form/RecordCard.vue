<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { usePage } from '@inertiajs/vue3'
import AdminCard from '../UI/AdminCard.vue'

/**
 * Beside the form of a record: its number and when it was created and last
 * changed, in the language of the panel. A date the record does not keep is
 * left out.
 */
defineProps({
    item: { type: Object, required: true },
})

const when = (at) => new Date(at).toLocaleString((usePage().props.locale || 'en').replace('_', '-'), { dateStyle: 'medium', timeStyle: 'short' })
</script>

<template>
    <AdminCard :title="$t('resource.form.record')" data-record-card>
        <dl class="space-y-3 text-sm">
            <div>
                <dt class="text-muted">{{ $t('resource.form.number') }}</dt>
                <dd data-record="number" class="font-medium text-fg tabular-nums">{{ item.id }}</dd>
            </div>
            <div v-if="item.created_at">
                <dt class="text-muted">{{ $t('resource.form.created') }}</dt>
                <dd data-record="created" class="text-fg">{{ when(item.created_at) }}</dd>
            </div>
            <div v-if="item.updated_at">
                <dt class="text-muted">{{ $t('resource.form.updated') }}</dt>
                <dd data-record="updated" class="text-fg">{{ when(item.updated_at) }}</dd>
            </div>
        </dl>
    </AdminCard>
</template>
