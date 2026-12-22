<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { ajaxHeaders } from '@atrium/Support/csrf'
import { letterOf } from '@atrium/Support/shortcut'
import { t } from '@atrium/Support/i18n'

/*
 * ⌘K (Ctrl+K): one field to get anywhere. It lists the sections of the
 * sidebar the administrator may open, filtered as they type, and — when the
 * search module shares `adminSearch` — the records of every module that
 * match. ↑ and ↓ choose, Enter opens, Esc closes.
 *
 * `open()` is exposed for the sidebar's button.
 */
const page = usePage()

const shown = ref(false)
const query = ref('')
const active = ref(0)
const records = ref([])
const loading = ref(false)
const failed = ref(false)
const input = ref(null)
let returnFocus = null
let timer = null
let request = 0

// The sidebar's entries, groups opened up: "Catalog › Products".
const sections = computed(() => (page.props.menu || []).flatMap((item) => {
    if (item.children?.length) {
        return item.children.filter((child) => child.route).map((child) => ({ label: child.label, hint: item.label, route: child.route }))
    }

    return item.route ? [{ label: item.label, hint: '', route: item.route }] : []
}))

const found = computed(() => {
    const text = query.value.trim().toLowerCase()
    const go = sections.value
        .filter((entry) => !text || entry.label.toLowerCase().includes(text) || entry.hint.toLowerCase().includes(text))
        .map((entry) => ({ kind: 'go', label: entry.label, hint: entry.hint, url: route(entry.route) }))

    return [...go, ...records.value]
})

const searchable = computed(() => Boolean(page.props.adminSearch?.url) && query.value.trim().length >= 2)

async function searchRecords() {
    const text = query.value.trim()
    if (!searchable.value) {
        records.value = []
        return
    }
    const ticket = ++request
    loading.value = true
    failed.value = false
    try {
        const response = await fetch(`${page.props.adminSearch.url}?${new URLSearchParams({ q: text })}`, {
            headers: ajaxHeaders(),
            credentials: 'same-origin',
        })
        if (!response.ok) throw new Error(String(response.status))
        const body = await response.json()
        if (ticket === request) {
            records.value = (body.groups || []).flatMap((group) => group.items.map((item) => ({
                kind: 'record', label: item.label, hint: item.hint ? `${group.label} · ${item.hint}` : group.label, url: item.url,
            })))
        }
    } catch {
        if (ticket === request) {
            records.value = []
            failed.value = true
        }
    } finally {
        if (ticket === request) loading.value = false
    }
}

watch(query, () => {
    active.value = 0
    records.value = []
    failed.value = false
    clearTimeout(timer)
    timer = setTimeout(searchRecords, 200)
})

async function open() {
    if (shown.value) return
    returnFocus = document.activeElement
    query.value = ''
    active.value = 0
    shown.value = true
    await nextTick()
    input.value?.focus()
}

function close() {
    if (!shown.value) return
    shown.value = false
    clearTimeout(timer)
    request++
    loading.value = false
    returnFocus?.focus?.()
    returnFocus = null
}

function choose(option) {
    if (!option) return
    close()
    router.visit(option.url)
}

function move(step) {
    const count = found.value.length
    if (!count) return
    active.value = (active.value + step + count) % count
    nextTick(() => document.getElementById(`palette-option-${active.value}`)?.scrollIntoView({ block: 'nearest' }))
}

// The K key wherever the layout puts its letter: "л" on a Russian keyboard
// is still K.
function shortcut(event) {
    if ((event.metaKey || event.ctrlKey) && !event.altKey && !event.shiftKey && letterOf(event) === 'k') {
        event.preventDefault()
        shown.value ? close() : open()
    }
}

onMounted(() => window.addEventListener('keydown', shortcut))
const stopNavigate = router.on('navigate', close)
onBeforeUnmount(() => {
    window.removeEventListener('keydown', shortcut)
    clearTimeout(timer)
    stopNavigate()
})

defineExpose({ open })
</script>

<template>
    <Teleport to="body">
        <div v-if="shown" class="fixed inset-0 z-50 flex items-start justify-center p-4 pt-[12vh]" data-palette>
            <div class="fixed inset-0 bg-black/50" @click="close" />
            <div
                role="dialog"
                aria-modal="true"
                :aria-label="t('layout.palette')"
                class="relative w-full max-w-xl overflow-hidden rounded-xl border border-line bg-surface shadow-xl"
                @keydown.esc.prevent="close"
            >
                <div class="flex items-center gap-3 border-b border-line px-4">
                    <svg class="h-5 w-5 shrink-0 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z" />
                    </svg>
                    <input
                        ref="input"
                        v-model="query"
                        type="text"
                        role="combobox"
                        autocomplete="off"
                        aria-expanded="true"
                        aria-controls="palette-options"
                        aria-autocomplete="list"
                        :aria-activedescendant="found.length ? `palette-option-${active}` : null"
                        :aria-label="t('layout.palette')"
                        :placeholder="t('layout.palette_placeholder')"
                        class="h-14 w-full border-0 bg-transparent px-0 text-base text-fg focus:outline-none focus:ring-0"
                        data-palette-input
                        @keydown.down.prevent="move(1)"
                        @keydown.up.prevent="move(-1)"
                        @keydown.enter.prevent="choose(found[active])"
                        @keydown.tab.prevent
                    />
                </div>

                <ul id="palette-options" role="listbox" :aria-label="t('layout.palette')" class="max-h-[60vh] overflow-y-auto py-2">
                    <template v-for="(option, index) in found" :key="option.kind + option.url">
                        <li
                            v-if="index === 0 || option.kind !== found[index - 1].kind"
                            role="presentation"
                            class="px-4 pb-1 pt-2 text-xs font-semibold uppercase tracking-wide text-muted"
                            :data-palette-heading="option.kind"
                        >
                            {{ option.kind === 'go' ? t('layout.palette_go') : t('layout.palette_records') }}
                        </li>
                        <li
                            :id="`palette-option-${index}`"
                            role="option"
                            :aria-selected="index === active"
                            class="mx-2 flex cursor-pointer items-center gap-3 rounded-md px-3 py-2 text-sm"
                            :class="index === active ? 'bg-accent-soft text-accent-soft-fg' : 'text-fg'"
                            :data-palette-option="option.kind"
                            @mousemove="active = index"
                            @click="choose(option)"
                        >
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-medium">{{ option.label }}</span>
                                <span v-if="option.hint" class="block truncate text-xs" :class="index === active ? '' : 'text-muted'">{{ option.hint }}</span>
                            </span>
                            <!-- The chosen line says so with an arrow too, not with its colour alone. -->
                            <svg v-if="index === active" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10l-5 5 5 5M20 4v7a4 4 0 01-4 4H4" />
                            </svg>
                        </li>
                    </template>
                    <li v-if="searchable && loading" role="presentation" class="px-4 py-2 text-sm text-muted" data-palette-loading>{{ t('common.loading') }}</li>
                    <li v-else-if="searchable && failed" role="presentation" class="px-4 py-2 text-sm text-danger" data-palette-failed>{{ t('layout.search_failed') }}</li>
                    <li v-else-if="!found.length" role="presentation" class="px-4 py-2 text-sm text-muted" data-palette-empty>{{ t('layout.search_nothing') }}</li>
                </ul>
            </div>
        </div>
    </Teleport>
</template>
