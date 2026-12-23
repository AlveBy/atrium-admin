<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { t } from '@atrium/Support/i18n'

/*
 * What the bottom bar of a phone opens: a panel over the lower part of the
 * page, with a title and a button that puts it away. The page above it stays
 * in reach; Esc closes the panel too.
 */
defineProps({
    title: { type: String, required: true },
    // Which panel of the bar it is.
    name: { type: String, required: true },
    // Down to the edge of the screen, where no bar stands under it.
    low: { type: Boolean, default: false },
})

const emit = defineEmits(['close'])
</script>

<template>
    <div
        role="region"
        :aria-label="title"
        class="fixed inset-x-0 z-40 max-h-[50vh] overflow-y-auto rounded-t-lg border border-b-0 border-field bg-surface p-3 shadow-[0_-6px_16px_rgb(0_0_0/0.2)]"
        :class="low ? 'bottom-0' : 'bottom-16'"
        :dusk="`builder-sheet-${name}`"
        @keydown.esc.prevent.stop="emit('close')"
    >
        <div class="mb-2 flex items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-fg">{{ title }}</h2>
            <button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-md border-2 border-field bg-surface px-3 text-sm font-medium text-fg hover:bg-hover focus:outline-none focus:ring-2 focus:ring-focus" :data-control="`close:${name}`" :dusk="`sheet-close-${name}`" @click="emit('close')">
                <span aria-hidden="true">✕</span> {{ t('builder.phone.close') }}
            </button>
        </div>
        <slot />
    </div>
</template>
