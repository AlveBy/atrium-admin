<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { ref, computed, onBeforeUnmount, provide } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import { shellKey } from '../Support/shell'
import AdminSidebar from '../Components/Admin/Layout/AdminSidebar.vue'
import AdminHeader from '../Components/Admin/Layout/AdminHeader.vue'
import AiHelper from '../Components/Admin/Layout/AiHelper.vue'
import CommandPalette from '../Components/Admin/Layout/CommandPalette.vue'

/**
 * The frame of the panel: sidebar, header, flash messages and the AI helper.
 *
 * It is the default layout of every admin page (see `layout` in app.js), so
 * Inertia keeps one instance of it between visits: the sidebar keeps its
 * scroll and its open groups, the helper its open chat, the header its
 * switchers. A page puts its title in its own <Head>.
 */
const page = usePage()

// Tells an <AdminLayout> inside a page that the frame is already there.
provide(shellKey, true)

const sidebarOpen = ref(false)
const palette = ref(null)
const sidebarCollapsed = ref(false)

const branding = computed(() => page.props.branding || {})
const menu = computed(() => page.props.menu || [])
const user = computed(() => page.props.auth?.user || {})

const toggleSidebar = () => {
    sidebarOpen.value = !sidebarOpen.value
}

const toggleCollapse = () => {
    sidebarCollapsed.value = !sidebarCollapsed.value
}

const closeSidebar = () => {
    sidebarOpen.value = false
}

// The phone's menu is a drawer over the page; a visit has to close it, as
// the old frame, rebuilt on every visit, did by itself.
const stopListening = router.on('navigate', closeSidebar)
onBeforeUnmount(stopListening)
</script>

<template>
    <div class="min-h-screen bg-page">
        <!-- Mobile sidebar overlay -->
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-40 bg-black/50 lg:hidden"
            @click="closeSidebar"
        />

        <!-- Sidebar -->
        <AdminSidebar
            :open="sidebarOpen"
            :collapsed="sidebarCollapsed"
            :menu="menu"
            :branding="branding"
            @close="closeSidebar"
            @palette="palette.open()"
        />

        <!-- Main content area -->
        <div
            class="transition-all duration-300"
            :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64'"
        >
            <!-- Header -->
            <AdminHeader
                :user="user"
                :branding="branding"
                @toggle-sidebar="toggleSidebar"
                @toggle-collapse="toggleCollapse"
            />

            <!-- Page content -->
            <main data-page-content="true" class="p-4 lg:p-6">
                <!-- Flash messages -->
                <!-- Success and error differ by icon and by the word read out, not only by colour. -->
                <div v-if="$page.props.flash?.success" data-flash="success" role="status" class="mb-4 flex items-start gap-3 p-4 bg-success-soft border border-success text-success-soft-fg rounded">
                    <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span><span class="sr-only">{{ $t('actions.success') }}: </span>{{ $page.props.flash.success }}</span>
                </div>
                <div v-if="$page.props.flash?.error" data-flash="error" role="alert" class="mb-4 flex items-start gap-3 p-4 bg-danger-soft border border-danger text-danger-soft-fg rounded">
                    <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    <span><span class="sr-only">{{ $t('actions.error') }}: </span>{{ $page.props.flash.error }}</span>
                </div>

                <slot />
            </main>
        </div>

        <AiHelper />
        <CommandPalette ref="palette" />
    </div>
</template>
