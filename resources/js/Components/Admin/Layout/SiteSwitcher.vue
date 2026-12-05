<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

defineProps({
    // The sidebar is narrowed to its icons: only the site's letter shows.
    collapsed: Boolean,
})

const page = usePage()

const sites = computed(() => page.props.sites || [])
const current = computed(() => page.props.currentSite || {})
const choosable = computed(() => sites.value.length > 1)
const letter = computed(() => (current.value.name || '?').trim().charAt(0).toUpperCase())

// "shop.example.com" or "example.com/blog": the address without its scheme.
const address = computed(() => {
    try {
        const url = new URL(current.value.url)

        return (url.host + url.pathname).replace(/\/$/, '')
    } catch {
        return ''
    }
})

const change = (event) => {
    router.post(route('admin.site'), { site_id: event.target.value }, {
        preserveScroll: true,
        preserveState: false,
    })
}
</script>

<template>
    <!--
        The site whose records are edited, at the top of the sidebar, above
        the menu it decides: in the header it was one more grey control among
        the others, and nobody found it. With one site the card only says
        which one; with more it is the switch.

        The native select lies on top of the card with transparent text, so a
        click, the keyboard and a phone's own picker all work; the card under
        it is what the eye sees, so it is hidden from screen readers then, and
        the select's label and hint say it instead.
    -->
    <div class="px-3 pt-3" :class="collapsed ? 'lg:px-2' : ''">
        <div
            data-site-card
            class="relative flex items-center gap-3 rounded-lg border border-sidebar-line px-2.5 py-2"
            :class="[choosable ? 'hover:bg-sidebar-hover' : '', collapsed ? 'lg:justify-center lg:px-1.5' : '']"
        >
            <span
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-sidebar-active text-sm font-semibold text-sidebar-active-fg"
                aria-hidden="true"
            >{{ letter }}</span>
            <span
                class="flex min-w-0 flex-1 flex-col leading-tight"
                :class="collapsed ? 'lg:hidden' : ''"
                :aria-hidden="choosable ? 'true' : null"
            >
                <span data-switcher-caption class="text-xs text-sidebar-muted">{{ $t('layout.site') }}</span>
                <span data-site-name class="truncate text-sm font-semibold">{{ current.name }}</span>
                <span v-if="address" data-site-address class="truncate text-xs text-sidebar-muted">{{ address }}</span>
            </span>
            <svg
                v-if="choosable"
                class="h-4 w-4 shrink-0 text-sidebar-muted"
                :class="collapsed ? 'lg:hidden' : ''"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
            </svg>

            <!-- Over the border too, edge to edge of the card: a click on its rounded corner opens the list. -->
            <select
                v-if="choosable"
                data-site-switcher
                name="site_id"
                :aria-label="$t('layout.site')"
                :aria-description="$t('layout.site_hint')"
                :title="$t('layout.site_hint')"
                :value="current.id"
                class="absolute -inset-px h-[calc(100%+2px)] w-[calc(100%+2px)] cursor-pointer appearance-none rounded-lg bg-transparent text-transparent focus:outline-none focus-visible:ring-2 focus-visible:ring-sidebar-accent"
                @change="change"
            >
                <option v-for="site in sites" :key="site.id" :value="site.id" class="bg-surface text-fg">
                    {{ site.name }}
                </option>
            </select>
        </div>
    </div>
</template>
