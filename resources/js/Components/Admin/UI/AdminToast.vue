<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'

/**
 * The answer of the last action ("Saved", "Could not delete…"), in a small
 * card at the bottom of the screen instead of a band that pushed the page
 * down.
 *
 * Success goes away by itself after a few seconds, but not while the pointer
 * or the keyboard is on it; an error stays until it is closed, so it is never
 * missed. Each kind has its own icon and its own word for a screen reader:
 * colour is never the only difference.
 */
const page = usePage()

// How long a success stays on the screen.
const SUCCESS_MS = 6000

const hidden = ref({ success: false, error: false })
const paused = ref(false)
let timer = null

const flash = computed(() => page.props.flash || {})
const success = computed(() => (hidden.value.success ? null : flash.value.success))
const error = computed(() => (hidden.value.error ? null : flash.value.error))

const stopTimer = () => {
    clearTimeout(timer)
    timer = null
}

const startTimer = () => {
    stopTimer()
    if (success.value && !paused.value) {
        timer = setTimeout(() => close('success'), SUCCESS_MS)
    }
}

const close = (kind) => {
    hidden.value = { ...hidden.value, [kind]: true }
    if (kind === 'success') stopTimer()
}

const pause = () => {
    paused.value = true
    stopTimer()
}

const resume = () => {
    paused.value = false
    startTimer()
}

// Every visit brings its own messages: show them again, even the same words.
watch(flash, () => {
    hidden.value = { success: false, error: false }
    paused.value = false
    startTimer()
}, { immediate: true })

onBeforeUnmount(stopTimer)
</script>

<template>
    <div
        class="pointer-events-none fixed inset-x-0 bottom-20 z-50 sm:bottom-4 flex flex-col items-center gap-2 px-4"
        data-toasts
    >
        <!-- Above the AI helper's button on a phone, beside it on a wider screen. -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-2 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div
                v-if="success"
                data-flash="success"
                role="status"
                class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-lg border border-success bg-success-soft py-3 pl-4 pr-2 text-sm text-success-soft-fg shadow-lg"
                @mouseenter="pause"
                @mouseleave="resume"
                @focusin="pause"
                @focusout="resume"
            >
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <span class="min-w-0 flex-1 py-0.5"><span class="sr-only">{{ $t('actions.success') }}: </span>{{ success }}</span>
                <button
                    type="button"
                    data-flash-close
                    class="shrink-0 rounded-md p-1 hover:bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :aria-label="$t('common.close')"
                    @click="close('success')"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </Transition>
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-2 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div
                v-if="error"
                data-flash="error"
                role="alert"
                class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-lg border border-danger bg-danger-soft py-3 pl-4 pr-2 text-sm text-danger-soft-fg shadow-lg"
            >
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
                <span class="min-w-0 flex-1 py-0.5"><span class="sr-only">{{ $t('actions.error') }}: </span>{{ error }}</span>
                <button
                    type="button"
                    data-flash-close
                    class="shrink-0 rounded-md p-1 hover:bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :aria-label="$t('common.close')"
                    @click="close('error')"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </Transition>
    </div>
</template>
