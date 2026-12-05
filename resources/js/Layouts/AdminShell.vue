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
import AdminToast from '../Components/Admin/UI/AdminToast.vue'

/**
 * The frame of the panel: sidebar, header, the messages of the last action
 * (AdminToast) and the AI helper.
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
                <slot />
            </main>
        </div>

        <AdminToast />
        <AiHelper />
        <CommandPalette ref="palette" />
    </div>
</template>
