<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/**
 * A theme or a site template on the "Themes and templates" screen: its
 * picture, name, description and what it brings. The slot holds what can be
 * done with it.
 */
import { label } from '@atrium/Support/labels'

const props = defineProps({
    design: { type: Object, required: true },
    labels: { type: Object, required: true },
})

const l = (key, params = {}) => label(props.labels, key, params)
</script>

<template>
    <article class="flex flex-col overflow-hidden rounded-lg bg-surface shadow">
        <img v-if="design.picture" data-picture :src="design.picture" :alt="l('picture_of', { name: design.label })" class="aspect-[16/10] w-full border-b border-line object-cover object-top" />
        <div v-else data-no-picture class="flex aspect-[16/10] w-full items-center justify-center border-b border-line bg-surface-alt text-sm text-muted">{{ l('no_picture') }}</div>

        <div class="flex flex-1 flex-col gap-3 p-4">
            <h3 class="text-lg font-semibold text-fg">{{ design.label }}</h3>
            <p v-if="design.description" class="text-sm text-muted">{{ design.description }}</p>

            <div v-if="design.brings?.length">
                <h4 class="text-sm font-medium text-fg">{{ l('brings') }}</h4>
                <ul data-brings class="mt-1 list-disc pl-5 text-sm text-fg">
                    <li v-for="item in design.brings" :key="item">{{ item }}</li>
                </ul>
            </div>

            <p v-if="design.theme" data-template-theme class="text-sm text-fg">{{ l('theme_line', { theme: design.theme }) }}</p>

            <div v-if="design.modules?.length">
                <h4 class="text-sm font-medium text-fg">{{ l('modules') }}</h4>
                <ul data-modules class="mt-1 list-disc pl-5 text-sm text-fg">
                    <li v-for="module in design.modules" :key="module.label" :data-installed="module.installed ? 'true' : 'false'">
                        {{ module.label }}
                        <span v-if="!module.installed" class="font-semibold">({{ l('module_missing') }})</span>
                    </li>
                </ul>
            </div>

            <div class="mt-auto flex flex-wrap items-center gap-3 pt-2">
                <slot />
            </div>
        </div>
    </article>
</template>
