<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { SCREENS } from '../../../Support/layoutTree'
import { t } from '@atrium/Support/i18n'

/*
 * The screen width the editor works with: a drawing and a name for each. The
 * chosen one has a tick and a thick border, so colour is not the only sign.
 */
defineProps({
    modelValue: { type: String, required: true },
})

const emit = defineEmits(['update:modelValue'])

const DRAWINGS = {
    desktop: 'M4 5h16v11H4zM9 20h6M12 16v4',
    tablet: 'M6 3h12v18H6zM11 18h2',
    phone: 'M8 3h8v18H8zM11 18h2',
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-2" role="group" :aria-label="t('builder.screens.label')">
        <button
            v-for="screen in SCREENS"
            :key="screen"
            type="button"
            class="inline-flex items-center gap-1.5 rounded-md border-2 px-3 py-1.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-focus max-lg:min-h-11"
            :class="modelValue === screen ? 'border-accent bg-accent-soft text-accent-soft-fg' : 'border-transparent bg-surface text-fg ring-1 ring-field hover:bg-hover'"
            :aria-pressed="modelValue === screen ? 'true' : 'false'"
            :dusk="`builder-screen-${screen}`"
            @click="emit('update:modelValue', screen)"
        >
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path :d="DRAWINGS[screen]" /></svg>
            {{ t(`fields.layout.screens.${screen}`) }}
            <span v-if="modelValue === screen" aria-hidden="true">✓</span>
        </button>
    </div>
</template>
