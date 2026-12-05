<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/**
 * What stopped a save, above the form: how many fields to fix and a link to
 * each, which opens its tab (and its language) and puts the cursor in it.
 * The message says "Not saved" in words, with a warning sign.
 */
defineProps({
    // From fieldErrors(): { field, key, message }, field null for an error
    // that belongs to no field of the form.
    errors: { type: Array, required: true },
})

const emit = defineEmits(['go'])
</script>

<template>
    <div
        data-error-summary
        role="alert"
        tabindex="-1"
        class="mb-6 rounded-lg border border-danger bg-danger-soft px-4 py-3 text-sm text-danger-soft-fg"
    >
        <p class="flex items-center gap-2 font-semibold">
            <svg class="h-5 w-5 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
            </svg>
            {{ $tc('resource.form.fix_fields', errors.length) }}
        </p>
        <ul class="mt-2 list-disc space-y-1 pl-12">
            <li v-for="error in errors" :key="error.key" :data-error-for="error.key">
                <button
                    v-if="error.field"
                    type="button"
                    data-action="go-to-field"
                    class="text-left font-medium underline underline-offset-2 hover:no-underline focus:outline-none focus:ring-2 focus:ring-focus"
                    @click="emit('go', error)"
                >{{ error.field.label || error.field.name }}</button><span v-if="error.field">: </span>{{ error.message }}
            </li>
        </ul>
    </div>
</template>
