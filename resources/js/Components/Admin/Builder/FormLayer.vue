<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import FormEditor from '../../../Pages/Admin/Builder/FormEditor.vue'
import { loadFormEditor } from '../../../Support/formLayer'
import { t } from '../../../Support/i18n'

/*
 * The form editor over the page editor: a window the size of the screen with
 * a heading and a button back to the page. The page under it stays as it was
 * (its selection, its scroll, its draft and its undo), and nothing in it can
 * be reached while this is open. The focus goes in, stays in, and goes back
 * to the button that opened it when this closes (the page editor does that).
 * Closing keeps the form's changes first, as a draft, or asks when they
 * cannot be kept.
 */
const props = defineProps({
    // Where the form editor is, as its own screen has it.
    url: { type: String, required: true },
    // How wide the page draws the form of the block that was opened, `{ width, viewport }`.
    page: { type: Object, default: null },
})

const emit = defineEmits(['close', 'published', 'pending'])

const root = ref(null)
const closer = ref(null)
const editor = ref(null)
// What the editor opens with, or why it does not: loading, ready, failed.
const state = ref('loading')
const opened = ref(null)
// A form asked for again after another person's change.
const attempt = ref(0)
let closing = false
let under = null
const version = usePage().version

async function load() {
    state.value = 'loading'

    opened.value = await loadFormEditor(props.url, version)
    state.value = opened.value ? 'ready' : 'failed'
    attempt.value++
}

async function close() {
    if (closing) return

    closing = true

    if (editor.value && !(await editor.value.settle()) && !window.confirm(t('builder.leave'))) {
        closing = false

        return
    }

    emit('close')
}

/** Tab goes round inside the window. */
function trap(event) {
    const controls = [...root.value.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled])')]
        .filter((control) => control.offsetParent !== null && !control.closest('[inert]'))

    if (!controls.length) return

    const first = controls[0]
    const last = controls[controls.length - 1]

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault()
        last.focus()
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault()
        first.focus()
    }
}

onMounted(() => {
    under = document.getElementById('app')

    if (under) under.inert = true

    nextTick(() => closer.value?.focus())
    load()
})

onBeforeUnmount(() => {
    if (under) under.inert = false
})
</script>

<template>
    <Teleport to="body">
        <div
            ref="root"
            data-form-layer
            role="dialog"
            aria-modal="true"
            aria-labelledby="form-layer-title"
            class="fixed inset-0 z-50 overflow-y-auto overscroll-contain bg-page"
            dusk="form-layer"
            @keydown.tab="trap"
            @keydown.esc="!editor && close()"
        >
            <div class="mx-auto max-w-[110rem] px-4 pb-6 sm:px-6">
                <header class="sticky top-0 z-30 -mx-4 mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-line bg-page px-4 py-3 sm:-mx-6 sm:px-6">
                    <h2 id="form-layer-title" class="text-xl font-bold text-fg" dusk="form-layer-title">
                        {{ opened ? t('builder.form.title', { title: opened.title }) : t('builder.form.layer.title') }}
                    </h2>
                    <button
                        ref="closer"
                        type="button"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-md border-2 border-field bg-surface px-3 text-sm font-medium text-fg hover:bg-hover focus:outline-none focus:ring-2 focus:ring-focus"
                        dusk="form-layer-close"
                        @click="close"
                    >
                        <span aria-hidden="true">✕</span> {{ t('builder.form.layer.close') }}
                    </button>
                </header>

                <p v-if="state === 'loading'" role="status" class="text-sm text-muted" dusk="form-layer-loading">⟳ {{ t('builder.form.layer.loading') }}</p>
                <p v-else-if="state === 'failed'" role="alert" class="rounded-md border-2 border-danger bg-danger-soft px-4 py-2 text-sm font-medium text-danger-soft-fg" dusk="form-layer-failed">⚠ {{ t('builder.form.layer.failed') }}</p>
                <FormEditor
                    v-else
                    :key="attempt"
                    ref="editor"
                    v-bind="opened"
                    layer
                    :page="page"
                    @close="close"
                    @reload="load"
                    @published="emit('published')"
                    @pending="emit('pending', $event)"
                />
            </div>
        </div>
    </Teleport>
</template>
