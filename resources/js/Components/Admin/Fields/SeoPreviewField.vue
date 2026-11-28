<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, inject, ref } from 'vue'
import { seoPreview, shorten } from '../../../Support/seoPreview'
import { t } from '@atrium/Support/i18n'

// The record's page as search results and a shared link will show it, drawn
// from what is on the form. Nothing is submitted.
defineOptions({ inheritAttrs: false })

const props = defineProps({
    label: { type: String, default: '' },
    preview: { type: Object, required: true },
})

const formData = inject('formData', ref({}))
const contentLocale = inject('contentLocale', ref(null))

const data = computed(() => formData.value || {})
const language = computed(() => contentLocale.value || props.preview.defaultLanguage)
const page = computed(() => seoPreview(props.preview, data.value, language.value))

const titleLength = computed(() => Array.from(page.value.fullTitle).length)
const descriptionLength = computed(() => Array.from(page.value.description).length)
const host = computed(() => String(props.preview.baseUrl || '').replace(/^[a-z]+:\/\//i, '').replace(/\/.*$/, ''))

/** An address or a path of the site, as one that can be compared. */
function full(address) {
    const base = String(props.preview.baseUrl || '').replace(/\/+$/, '')

    return (address.startsWith('/') ? base + address : address).replace(/\/+$/, '')
}

const warnings = computed(() => {
    const found = []
    const add = (key, replacements = {}) => found.push({ key, text: t(`fields.seo_preview.${key}`, replacements) })
    const canonical = String(data.value.seo_canonical_url || '').trim()

    if (String(data.value.seo_robots || '').includes('noindex')) add('noindex')
    if (data.value.active === false || data.value.active === 0) add('inactive')
    if (canonical !== '' && full(canonical) !== full(page.value.url)) add('canonical', { address: canonical })
    if (titleLength.value > props.preview.titleLimit) add('title_long', { limit: props.preview.titleLimit })
    if (descriptionLength.value > props.preview.descriptionLimit) add('description_long', { limit: props.preview.descriptionLimit })

    return found
})
</script>

<template>
    <div class="seo-preview space-y-3" data-seo-preview>
        <p class="text-sm font-medium text-fg">{{ label }}</p>

        <figure>
            <figcaption class="mb-1 text-sm text-muted">{{ $t('fields.seo_preview.search') }}</figcaption>
            <div class="max-w-xl rounded-md border border-line bg-surface p-3">
                <p class="text-sm text-muted break-all" data-seo-url>{{ page.url }}</p>
                <p class="text-lg text-accent break-words" data-seo-title>{{ page.fullTitle ? shorten(page.fullTitle, preview.titleLimit) : $t('fields.seo_preview.no_title') }}</p>
                <p class="text-sm text-fg break-words" data-seo-description>{{ page.description ? shorten(page.description, preview.descriptionLimit) : $t('fields.seo_preview.no_description') }}</p>
            </div>
        </figure>

        <figure>
            <figcaption class="mb-1 text-sm text-muted">{{ $t('fields.seo_preview.share') }}</figcaption>
            <div class="max-w-md overflow-hidden rounded-md border border-line bg-surface">
                <img v-if="page.image" :src="page.image" alt="" class="aspect-[1.91/1] w-full object-cover" data-seo-image />
                <p v-else class="border-b border-line bg-surface-alt p-3 text-sm text-fg" data-seo-no-image>{{ $t('fields.seo_preview.no_image') }}</p>
                <div class="p-3">
                    <p class="text-xs text-muted break-all">{{ host }}</p>
                    <p class="font-medium text-fg break-words" data-seo-share-title>{{ page.title || $t('fields.seo_preview.no_title') }}</p>
                    <p v-if="page.description" class="text-sm text-muted break-words">{{ shorten(page.description, preview.descriptionLimit) }}</p>
                </div>
            </div>
        </figure>

        <p class="text-sm text-muted">
            <span data-seo-title-length>{{ $t('fields.seo_preview.title_length', { count: titleLength, limit: preview.titleLimit }) }}</span>
            ·
            <span data-seo-description-length>{{ $t('fields.seo_preview.description_length', { count: descriptionLength, limit: preview.descriptionLimit }) }}</span>
        </p>

        <ul v-if="warnings.length" class="max-w-xl space-y-2" role="status">
            <li
                v-for="warning in warnings"
                :key="warning.key"
                :data-seo-warning="warning.key"
                class="flex gap-2 rounded-md bg-warning-soft px-3 py-2 text-sm text-warning-soft-fg"
            >
                <span aria-hidden="true">⚠</span>
                <span class="break-words">{{ warning.text }}</span>
            </li>
        </ul>

        <p class="text-sm text-muted">{{ $t('fields.seo_preview.note') }}</p>
    </div>
</template>
