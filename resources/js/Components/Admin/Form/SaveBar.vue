<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed } from 'vue'
import AdminButton from '../UI/AdminButton.vue'
import { saveShortcut } from '../../../Support/recordForm'

/**
 * The foot of a record form, kept in sight while the form scrolls: whether
 * there is anything to save, said in words and with an icon (never by colour
 * alone), the shortcut, the way back to the list and the button.
 */
const props = defineProps({
    dirty: Boolean,
    processing: Boolean,
    // A record the role may only look at: the way back and nothing to save.
    readOnly: Boolean,
    errorCount: { type: Number, default: 0 },
    // What the bar says when nothing waits to be saved: "All changes saved"
    // on a record, nothing on a new one.
    cleanLabel: { type: String, default: null },
    saveLabel: { type: String, required: true },
    backHref: { type: String, required: true },
})

const state = computed(() => {
    if (props.processing) return 'saving'
    if (props.errorCount) return 'error'
    if (props.dirty) return 'dirty'

    return 'clean'
})

const shortcut = saveShortcut()
</script>

<template>
    <div
        data-save-bar
        class="sticky bottom-0 z-10 mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border border-line bg-surface px-4 py-3 shadow-lg"
    >
        <p
            v-if="!readOnly"
            :data-save-state="state"
            role="status"
            :class="[
                'flex min-w-0 items-center gap-2 text-sm',
                state === 'error' ? 'font-medium text-danger-soft-fg' : 'text-fg',
            ]"
        >
            <!-- Saving: a spinner. -->
            <svg v-if="state === 'saving'" class="h-4 w-4 shrink-0 animate-spin" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
            </svg>
            <!-- Not saved: a warning sign. -->
            <svg v-else-if="state === 'error'" class="h-4 w-4 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
            </svg>
            <!-- Edited: a pencil. -->
            <svg v-else-if="state === 'dirty'" class="h-4 w-4 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.86 3.49a2.1 2.1 0 0 1 2.97 2.97L7.5 18.79 3 20l1.21-4.5L16.86 3.49z" />
            </svg>
            <!-- Saved: a tick. -->
            <svg v-else-if="cleanLabel" class="h-4 w-4 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
            </svg>

            <span v-if="state === 'saving'">{{ $t('resource.form.saving') }}</span>
            <span v-else-if="state === 'error'">{{ $tc('resource.form.not_saved', errorCount) }}</span>
            <span v-else-if="state === 'dirty'">{{ $t('resource.form.unsaved') }}</span>
            <span v-else-if="cleanLabel">{{ cleanLabel }}</span>
        </p>

        <div class="ml-auto flex items-center gap-3">
            <span v-if="!readOnly" data-save-shortcut class="hidden text-sm text-muted sm:inline">
                {{ $t('resource.form.shortcut', { keys: shortcut }) }}
            </span>
            <AdminButton data-action="cancel" :href="backHref" variant="secondary">
                {{ $t('resource.form.back_to_list') }}
            </AdminButton>
            <AdminButton v-if="!readOnly" data-action="save" type="submit" :loading="processing">
                {{ saveLabel }}
            </AdminButton>
        </div>
    </div>
</template>
