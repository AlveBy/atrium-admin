<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed } from 'vue'

/*
 * One of a few choices, each in sight and one press away: radio buttons, so
 * that the arrow keys go through them. The chosen one is framed and ticked,
 * not told by colour alone. A choice may draw the columns it stands for.
 */
const props = defineProps({
    // { name, label, options: [{ value, label, bars?, disabled? }], disabled? }
    field: { type: Object, required: true },
    modelValue: { type: [String, Number], default: '' },
    // The words for "nothing chosen", when that is a choice.
    unset: { type: String, default: null },
})

const emit = defineEmits(['update:modelValue'])

const choices = computed(() => [...(props.unset === null ? [] : [{ value: '', label: props.unset }]), ...props.field.options])
const chosen = (choice) => String(props.modelValue ?? '') === String(choice.value)
</script>

<template>
    <fieldset :disabled="field.disabled">
        <legend class="text-sm font-medium text-fg">{{ field.label }}</legend>
        <div class="mt-1 flex flex-wrap gap-1">
            <label v-for="choice in choices" :key="choice.value" class="cursor-pointer" :class="{ 'cursor-not-allowed opacity-50': field.disabled || choice.disabled }" :data-choice="choice.value">
                <input type="radio" class="peer sr-only" :name="field.name" :value="choice.value" :checked="chosen(choice)" :disabled="choice.disabled" @change="emit('update:modelValue', choice.value)">
                <span class="flex items-center gap-1.5 rounded-md border-2 px-2.5 py-1 text-sm font-medium peer-focus-visible:ring-2 peer-focus-visible:ring-focus max-lg:min-h-11" :class="chosen(choice) ? 'border-accent bg-accent-soft text-accent-soft-fg' : 'border-field bg-surface text-fg hover:bg-hover'">
                    <span v-if="choice.bars" aria-hidden="true" class="flex h-3.5 w-8 gap-0.5">
                        <span v-for="(bar, at) in choice.bars" :key="at" class="rounded-sm border border-current" :style="{ flexGrow: bar }" />
                    </span>
                    {{ choice.label }}
                    <span v-if="chosen(choice)" aria-hidden="true">✓</span>
                </span>
            </label>
        </div>
    </fieldset>
</template>
