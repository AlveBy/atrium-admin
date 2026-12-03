<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/*
 * One line under the title of a page: what the section is for, from the
 * help of the page. Nothing without help.
 */
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const summary = computed(() => usePage().props.help?.summary)
</script>

<template>
    <p v-if="summary" data-help-summary class="mt-1 max-w-3xl text-sm text-muted">{{ summary }}</p>
</template>
