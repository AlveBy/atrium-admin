<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'

const props = defineProps({
    item: {
        type: Object,
        required: true
    },
    collapsed: Boolean
})

const page = usePage()

const hasChildren = computed(() => {
    return props.item.children && props.item.children.length > 0
})

// route() gives an absolute URL and page.url is a path, so compare paths.
// The dashboard sits at the panel root and is selected only there; any
// other entry also covers its sub-pages (/admin/news/5/edit → News).
// An #anchor a redirect adds (…/security#recovery) is not part of the page.
const matches = (name) => {
    const path = route(name, undefined, false)
    const url = page.url.split('#')[0].split('?')[0]
    if (url === path) return true
    return path !== route('admin.dashboard', undefined, false) && url.startsWith(path + '/')
}

const isActive = computed(() => Boolean(props.item.route) && matches(props.item.route))

const isChildActive = computed(() => {
    if (!hasChildren.value) return false
    return props.item.children.some(child => child.route && matches(child.route))
})

// A group is opened and closed by the person, and stays so on the next visit
// and after a reload: the browser keeps the state of each group by its key.
const STORAGE = 'atrium.menu.groups'
const groupId = computed(() => String(props.item.key || props.item.label))
const listId = computed(() => 'menu-group-' + groupId.value.replace(/[^A-Za-z0-9_-]/g, '-'))
// The line of the group's built-in help: under the open group, at the top of
// the flyout, and read out with the group's button.
const aboutId = computed(() => listId.value + '-about')

const remembered = () => {
    try {
        return JSON.parse(localStorage.getItem(STORAGE) || '{}') || {}
    } catch {
        return {}
    }
}

const remember = (open) => {
    try {
        localStorage.setItem(STORAGE, JSON.stringify({ ...remembered(), [groupId.value]: open }))
    } catch {
        // Storage is off (a private window): the group just forgets.
    }
}

const isOpen = ref(hasChildren.value && remembered()[groupId.value] === true)

// Open the group that holds the current page, on load and after every visit.
// The sidebar outlives visits now, so a group the person opened stays open and
// one they closed is not forced open until they go to another page inside it.
watch(isChildActive, (active) => {
    if (active) {
        isOpen.value = true
    }
}, { immediate: true })

// The narrow sidebar has no room for the entries: the group's button opens
// them beside it, over the page, and a visit, Escape or a click elsewhere
// closes them.
const button = ref(null)
const root = ref(null)
const flyout = ref(false)
const flyoutAt = ref({})

const closeFlyout = (focus = false) => {
    flyout.value = false
    if (focus) button.value?.focus()
}

const onDocumentClick = (event) => {
    if (!root.value?.contains(event.target)) closeFlyout()
}

watch(flyout, (open) => {
    if (open) {
        document.addEventListener('click', onDocumentClick)
    } else {
        document.removeEventListener('click', onDocumentClick)
    }
})

watch(() => props.collapsed, () => closeFlyout())

const stopListening = router.on('navigate', () => closeFlyout())
onBeforeUnmount(() => {
    stopListening()
    document.removeEventListener('click', onDocumentClick)
})

const toggleOpen = () => {
    if (!hasChildren.value) return

    if (props.collapsed) {
        // Level with the button, just past the edge of the sidebar.
        const rect = button.value.getBoundingClientRect()
        const edge = button.value.closest('aside')?.getBoundingClientRect().right ?? rect.right
        flyoutAt.value = { top: `${rect.top}px`, left: `${edge + 8}px`, maxHeight: `calc(100vh - ${rect.top + 8}px)` }
        flyout.value = !flyout.value
        return
    }

    isOpen.value = !isOpen.value
    remember(isOpen.value)
}

const expanded = computed(() => props.collapsed ? flyout.value : isOpen.value)

// Focus that leaves the group (Tab past its last entry) closes the flyout.
// Where it went is known once it has arrived: the event may not say.
const onFocusOut = () => {
    setTimeout(() => {
        if (flyout.value && !root.value?.contains(document.activeElement)) closeFlyout()
    })
}

const icons = {
    home: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />`,
    users: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />`,
    settings: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />`,
    folder: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />`,
    document: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />`,
    chart: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />`,
    'file-text': `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />`,
    package: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />`,
    'help-circle': `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />`,
    briefcase: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />`,
    star: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />`,
    tool: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />`,
    info: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />`,
    image: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />`,
    inbox: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />`,
    'shopping-cart': `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />`,
    globe: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />`,
    shield: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />`,
    clock: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />`,
    chat: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h8m-8 4h5m-9 6l2.6-3.9A2 2 0 018.3 15H19a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v14z" />`,
    trash: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />`,
    search: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />`,
    'check-square': `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 11l3 3 8-8M20 12v6a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h9" />`,
    newspaper: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />`,
    tag: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />`,
    'map-pin': `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />`,
    layout: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z" />`,
    exchange: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />`,
    refresh: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />`,
    cloud: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />`,
    store: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />`,
    menu: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7" />`,
    window: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h12a2 2 0 012 2v12a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm0 3h16M7 6.5h.01M10 6.5h.01" />`,
    translate: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129" />`,
    key: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />`,
    bolt: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />`,
    puzzle: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z" />`,
    swatch: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />`,
    lock: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />`,
    bell: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />`,
    chevronDown: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />`,
    default: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />`
}

// The selected entry differs by weight and a 3px bar on the left, not by
// colour alone; its icon takes the text colour, the others stay muted.
const linkBase = 'flex items-center px-3 py-2 text-sm rounded-lg transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-sidebar-accent'
const activeClass = 'bg-sidebar-active text-sidebar-active-fg font-semibold shadow-[inset_3px_0_0_var(--atrium-sidebar-accent)]'
const idleClass = 'text-sidebar-fg font-medium hover:bg-sidebar-hover'

const childActive = (child) => matches(child.route)

const iconComponent = computed(() => {
    return icons[props.item.icon] || icons.default
})
</script>

<template>
    <li ref="root" @focusout="onFocusOut" @keydown.esc="flyout && closeFlyout(true)">
        <!-- Item with children (submenu) -->
        <template v-if="hasChildren">
            <!-- A group that holds the current page is marked by weight and,
                 while its entries are out of sight, by the selected entry's
                 bar: never by colour alone. -->
            <button
                ref="button"
                type="button"
                :data-menu-group="groupId"
                @click="toggleOpen"
                class="w-full flex items-center px-3 py-2 text-sm rounded-lg transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-sidebar-accent"
                :class="[
                    isChildActive && (collapsed || !isOpen) ? activeClass : (isChildActive ? 'text-sidebar-fg font-semibold hover:bg-sidebar-hover' : idleClass),
                    collapsed ? 'justify-center' : 'justify-between'
                ]"
                :aria-expanded="expanded ? 'true' : 'false'"
                :aria-controls="listId"
                :aria-describedby="item.description ? aboutId : undefined"
                :aria-label="collapsed ? item.label : undefined"
                :title="collapsed ? item.label : (item.description || '')"
            >
                <span class="flex items-center">
                    <svg
                        class="w-5 h-5 flex-shrink-0"
                        :class="[collapsed ? '' : 'mr-3', isChildActive ? '' : 'text-sidebar-muted']"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        aria-hidden="true"
                        v-html="iconComponent"
                    />
                    <span v-if="!collapsed">{{ item.label }}</span>
                </span>
                <svg
                    v-if="!collapsed"
                    class="w-4 h-4 text-sidebar-muted transition-transform duration-200"
                    aria-hidden="true"
                    :class="{ 'rotate-180': isOpen }"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    v-html="icons.chevronDown"
                />
            </button>

            <p
                v-if="item.description && !collapsed"
                v-show="isOpen"
                :id="aboutId"
                data-menu-group-about
                class="mt-1 ml-4 pl-3 pr-2 text-xs leading-snug text-sidebar-muted"
            >
                {{ item.description }}
            </p>

            <!-- Submenu: under the group, or beside the narrow sidebar -->
            <ul
                v-show="expanded"
                :id="listId"
                :data-menu-flyout="collapsed ? groupId : undefined"
                :class="collapsed
                    ? 'fixed z-50 w-56 space-y-1 overflow-y-auto rounded-lg border border-sidebar-line bg-sidebar p-2 shadow-lg'
                    : 'mt-1 ml-4 space-y-1 border-l border-sidebar-line pl-3'"
                :style="collapsed ? flyoutAt : undefined"
            >
                <li
                    v-if="collapsed"
                    class="px-3 pt-1 pb-2 text-xs font-semibold uppercase tracking-wide text-sidebar-muted"
                    aria-hidden="true"
                >
                    {{ item.label }}
                </li>
                <li
                    v-if="collapsed && item.description"
                    :id="aboutId"
                    data-menu-group-about
                    class="px-3 pb-2 text-xs leading-snug text-sidebar-muted"
                >
                    {{ item.description }}
                </li>
                <li v-for="child in item.children" :key="child.route">
                    <Link
                        :data-menu-route="child.route"
                        :href="route(child.route)"
                        :class="[linkBase, childActive(child) ? activeClass : idleClass]"
                        :aria-current="childActive(child) ? 'page' : undefined"
                    >
                        {{ child.label }}
                    </Link>
                </li>
            </ul>
        </template>

        <!-- Simple item without children -->
        <template v-else>
            <Link
                :data-menu-route="item.route"
                :href="route(item.route)"
                :class="[linkBase, isActive ? activeClass : idleClass, collapsed ? 'justify-center' : '']"
                :aria-current="isActive ? 'page' : undefined"
                :title="collapsed ? item.label : ''"
            >
                <svg
                    class="w-5 h-5 flex-shrink-0"
                    :class="[collapsed ? '' : 'mr-3', isActive ? '' : 'text-sidebar-muted']"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    aria-hidden="true"
                    v-html="iconComponent"
                />
                <span v-if="!collapsed">{{ item.label }}</span>
            </Link>
        </template>
    </li>
</template>
