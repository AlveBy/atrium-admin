<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/**
 * "My messengers" of alveby/atrium-notifications: the Telegram and Slack
 * accounts linked to the administrator, and a one-time code to link one.
 * The module's strings come in the `t` prop.
 */
import { ref } from 'vue'
import { router, Head } from '@inertiajs/vue3'
import AdminButton from '@atrium/Components/Admin/UI/AdminButton.vue'
import AdminCard from '@atrium/Components/Admin/UI/AdminCard.vue'
import { label } from '@atrium/Support/labels'

const props = defineProps({
    t: { type: Object, required: true },
    code: { type: String, default: null },
    minutes: { type: Number, required: true },
    linked: { type: Array, required: true },
})

const l = (key, params = {}) => label(props.t, key, params)
const busy = ref(false)
const done = () => { busy.value = false }

function getCode() {
    busy.value = true
    router.post(route('admin.notifications.messengers.code'), {}, { preserveScroll: true, onFinish: done })
}

function unlink(identity) {
    busy.value = true
    router.delete(identity.unlink_url, { preserveScroll: true, onFinish: done })
}
</script>

<template>
    <Head :title="l('title')" />
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-fg">{{ l('title') }}</h1>
        <p class="mt-1 text-sm text-muted">{{ l('hint') }}</p>
    </div>

    <div dusk="msg-page" class="max-w-3xl space-y-6">
        <AdminCard :title="l('linked_title')">
            <p v-if="!linked.length" dusk="msg-none" class="text-sm text-muted">{{ l('none') }}</p>
            <ul v-else class="divide-y divide-line">
                <li v-for="identity in linked" :key="identity.id" :dusk="`msg-linked-${identity.id}`" class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                    <div class="min-w-0">
                        <strong class="text-fg">{{ identity.label }}</strong>
                        <div class="text-sm text-muted break-words">{{ l('who', { id: identity.who }) }}</div>
                    </div>
                    <AdminButton variant="outline" size="sm" :disabled="busy" :dusk="`msg-unlink-${identity.id}`" @click="unlink(identity)">
                        {{ l('unlink') }}<span class="sr-only"> {{ identity.label }}</span>
                    </AdminButton>
                </li>
            </ul>
        </AdminCard>

        <AdminCard :title="l('link_title')">
            <ol class="list-decimal space-y-1 pl-5 text-sm text-fg">
                <li>{{ l('step_code') }}</li>
                <li>{{ l('step_telegram') }}</li>
                <li>{{ l('step_slack') }}</li>
            </ol>
            <div v-if="code" role="status" class="mt-4 rounded border border-line bg-page p-4">
                <p class="text-sm text-fg">{{ l('code_label', { minutes }) }}</p>
                <p dusk="msg-code" class="mt-2 font-mono text-2xl font-bold tracking-widest text-fg select-all">/link {{ code }}</p>
            </div>
            <AdminButton class="mt-4" :disabled="busy" dusk="msg-get-code" @click="getCode">{{ l('get_code') }}</AdminButton>
        </AdminCard>
    </div>
</template>
