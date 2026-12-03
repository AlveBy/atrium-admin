<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/*
 * The "Help" button of the header and the panel it opens at the side, over
 * the page: what the section is for, the sections it works with, the first
 * steps and the full guide. The texts come with the page (the `help` prop,
 * from the help files of the packages); a page without help has no button.
 *
 * The panel is a dialog: the keyboard stays inside it while it is open,
 * Escape closes it and puts the keyboard back on the button.
 */
import { computed, nextTick, ref, useId, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

const page = usePage()
const help = computed(() => page.props.help || null)

const open = ref(false)
const button = ref(null)
const panel = ref(null)
const titleId = useId()
const panelId = useId()

// The entries of the menu, groups unfolded: what this administrator may open.
const entries = computed(() => (page.props.menu || []).flatMap((item) => [item, ...(item.children || [])]).filter((item) => item.route))

// A page's key is the second part of its routes: admin.{key}.index.
const entryOf = (key) => entries.value.find((item) => item.route.split('.')[1] === key)

const title = computed(() => entryOf(help.value?.key)?.label || null)

// Linked sections the administrator may open; the others are left out.
const related = computed(() => (help.value?.related || []).map(entryOf).filter(Boolean))

const show = async () => {
    open.value = true
    await nextTick()
    panel.value?.focus()
}

const close = () => {
    open.value = false
    button.value?.focus()
}

// Another page has its own help: the panel does not stay open over it.
watch(() => page.url, () => {
    open.value = false
})

// Tab goes round the controls of the panel while it is open.
const trapTab = (event) => {
    const controls = [...panel.value.querySelectorAll('a[href], button')]
    const first = controls[0]
    const last = controls[controls.length - 1]

    if (event.shiftKey && [first, panel.value].includes(document.activeElement)) {
        event.preventDefault()
        last.focus()
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault()
        first.focus()
    }
}
</script>

<template>
    <button
        v-if="help"
        ref="button"
        type="button"
        data-action="help"
        class="flex items-center gap-1.5 rounded-md px-2 py-2 text-sm text-muted hover:bg-hover hover:text-fg focus:outline-none focus-visible:ring-2 focus-visible:ring-focus"
        :title="$t('layout.help.open')"
        aria-haspopup="dialog"
        :aria-expanded="open ? 'true' : 'false'"
        :aria-controls="panelId"
        @click="show"
    >
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span class="hidden sm:inline">{{ $t('layout.help.button') }}</span>
        <span class="sr-only sm:hidden">{{ $t('layout.help.open') }}</span>
    </button>

    <Teleport to="body">
        <div v-if="help && open" class="fixed inset-0 z-50" @keydown.esc="close" @keydown.tab="trapTab">
            <div class="absolute inset-0 bg-black/50" data-help-backdrop @click="close" />
            <aside
                :id="panelId"
                ref="panel"
                role="dialog"
                aria-modal="true"
                :aria-labelledby="titleId"
                tabindex="-1"
                data-help-panel
                class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col overflow-y-auto border-l border-line bg-surface text-fg shadow-xl focus:outline-none"
            >
                <div class="flex items-start justify-between gap-4 border-b border-line px-6 py-4">
                    <h2 :id="titleId" class="text-lg font-semibold">{{ title || $t('layout.help.title') }}</h2>
                    <button
                        type="button"
                        data-action="help-close"
                        class="rounded-md p-1 text-muted hover:bg-hover hover:text-fg focus:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                        :aria-label="$t('layout.help.close')"
                        @click="close"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="space-y-6 px-6 py-5 text-sm leading-relaxed">
                    <p data-help-lead class="text-base">{{ help.summary }}</p>

                    <section v-if="help.about" aria-labelledby="help-about">
                        <h3 id="help-about" class="mb-2 font-semibold">{{ $t('layout.help.about') }}</h3>
                        <p data-help-about>{{ help.about }}</p>
                    </section>

                    <section v-if="related.length" aria-labelledby="help-related">
                        <h3 id="help-related" class="mb-2 font-semibold">{{ $t('layout.help.related') }}</h3>
                        <ul class="list-disc space-y-1 pl-5">
                            <li v-for="entry in related" :key="entry.route">
                                <Link :href="route(entry.route)" :data-help-related="entry.route" class="underline hover:no-underline">{{ entry.label }}</Link>
                            </li>
                        </ul>
                    </section>

                    <section v-if="help.steps.length" aria-labelledby="help-steps">
                        <h3 id="help-steps" class="mb-2 font-semibold">{{ $t('layout.help.steps') }}</h3>
                        <ol data-help-steps class="list-decimal space-y-1 pl-5">
                            <li v-for="step in help.steps" :key="step">{{ step }}</li>
                        </ol>
                    </section>

                    <a
                        v-if="help.guide"
                        :href="help.guide"
                        target="_blank"
                        rel="noopener"
                        data-help-guide
                        class="inline-flex items-center gap-1.5 font-medium underline hover:no-underline"
                    >
                        {{ $t('layout.help.guide') }}
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                        <span class="sr-only">({{ $t('layout.help.new_tab') }})</span>
                    </a>
                </div>
            </aside>
        </div>
    </Teleport>
</template>
