<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/**
 * "Recently edited" tile: the records last changed in any module, each with
 * what happened (in words and with an icon), who did it and when, and a link
 * back to its form while the record is there.
 */
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

defineProps({
    title: { type: String, default: '' },
    data: { type: Object, required: true },
})

const locale = computed(() => (usePage().props.locale || 'en').replace('_', '-'))

// "12 minutes ago", "yesterday"; a date once it is more than a week old.
const STEPS = [['second', 60], ['minute', 60], ['hour', 24], ['day', 7]]

const when = (iso) => {
    let amount = (new Date(iso).getTime() - Date.now()) / 1000

    for (const [unit, size] of STEPS) {
        if (Math.abs(amount) < size) {
            return new Intl.RelativeTimeFormat(locale.value, { numeric: 'auto' }).format(Math.round(amount), unit)
        }
        amount /= size
    }

    return new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium' }).format(new Date(iso))
}

const ICONS = {
    created: 'M12 5v14M5 12h14',
    updated: 'M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4',
    deleted: 'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13',
    restored: 'M4 12a8 8 0 1 0 2.3-5.7M4 4v4h4',
}
</script>

<template>
    <section class="rounded-lg border border-line bg-surface shadow" data-gadget="recent-changes" :aria-label="title">
        <div class="flex items-baseline justify-between gap-3 border-b border-line px-5 py-3.5">
            <h2 class="text-sm font-semibold text-fg">{{ title }}</h2>
            <Link v-if="data.allUrl" :href="data.allUrl" class="text-sm font-medium text-accent hover:text-accent-hover hover:underline" data-action="activity-log">
                {{ $t('menu.activity') }}
            </Link>
        </div>

        <p v-if="!data.items.length" class="px-5 py-6 text-sm text-muted" data-recent-empty>
            {{ $t('dashboard.recent_changes.empty') }}
        </p>

        <ul v-else class="divide-y divide-line">
            <li v-for="item in data.items" :key="item.id" class="flex items-center gap-3 px-5 py-2.5" :data-change="item.event">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-off text-off-fg">
                    <svg class="h-4 w-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path :d="ICONS[item.event] || ICONS.updated" />
                    </svg>
                </span>
                <div class="min-w-0 flex-1">
                    <Link v-if="item.url" :href="item.url" class="block truncate text-sm font-medium text-fg hover:text-accent hover:underline" data-action="open-record">
                        {{ item.title || $t('dashboard.recent_changes.untitled') }}
                    </Link>
                    <span v-else class="block truncate text-sm font-medium text-fg">
                        {{ item.title || $t('dashboard.recent_changes.untitled') }}
                    </span>
                    <span class="block truncate text-xs text-muted" data-change-meta>
                        {{ item.module }} · {{ $t(`history.events.${item.event}`) }} · {{ item.mine ? $t('dashboard.recent_changes.you') : (item.who || $t('dashboard.recent_changes.system')) }}, <time :datetime="item.at">{{ when(item.at) }}</time>
                    </span>
                </div>
            </li>
        </ul>
    </section>
</template>
