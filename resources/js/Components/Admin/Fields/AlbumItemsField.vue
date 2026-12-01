<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, inject, nextTick, reactive, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AdminButton from '../UI/AdminButton.vue'
import { ajaxHeaders, responseErrorMessage } from '../../../Support/csrf'

// An album's photos and videos (Atrium\Gallery\Fields\AlbumItemsField, whose
// texts come with it): added in bulk, put in order by dragging or with the
// buttons, captioned in the content language chosen on the form. A new array
// is emitted on every change.
defineOptions({ inheritAttrs: false })

const props = defineProps({
    name: { type: String, required: true },
    label: { type: String, default: '' },
    hint: { type: String, default: null },
    modelValue: { type: [Array, String], default: () => [] },
    texts: { type: Object, required: true },
    uploadUrl: { type: String, required: true },
    videoUploadUrl: { type: String, required: true },
    maxItems: { type: Number, required: true },
    // Kilobytes, as the server counts them.
    imageMaxSize: { type: Number, required: true },
    videoMaxSize: { type: Number, required: true },
    disabled: { type: Boolean, default: false },
    readonly: { type: Boolean, default: false },
    error: { type: String, default: null },
})

const emit = defineEmits(['update:modelValue'])

/** Files sent at once. */
const PARALLEL = 3

const items = computed(() => (Array.isArray(props.modelValue) ? props.modelValue : []))
const locked = computed(() => props.disabled || props.readonly)

// The list as last emitted: uploads that finish together must not overwrite
// each other before the form hands the new value back.
let current = []

watch(items, (value) => { current = value }, { immediate: true })

function put(list) {
    current = list
    emit('update:modelValue', list)
}

function set(index, changes) {
    put(current.map((item, at) => (at === index ? { ...item, ...changes } : item)))
}

const blank = (changes) => ({ id: null, image: null, video_url: null, video_file: null, caption: {}, ...changes })

const fill = (text, values) => Object.entries(values).reduce((done, [key, value]) => done.replace(`:${key}`, value), text)

const page = usePage()
const contentLocale = inject('contentLocale', ref(null))
const languages = computed(() => page.props.contentLocales || [])
const language = computed(() => contentLocale.value || (languages.value.find((one) => one.default) || {}).code || 'en')

/** An empty caption arrives from the server as a list. */
const captions = (item) => (item.caption && !Array.isArray(item.caption) ? item.caption : {})

function caption(index, text) {
    set(index, { caption: { ...captions(current[index]), [language.value]: text } })
}

const kind = (item) => (item.video_file ? 'video_file' : item.video_url ? 'video_link' : 'photo')
const source = (value) => (/^(https?:)?\/\/|^\//i.test(value) ? value : `/storage/${value}`)

/** Why a video has no picture yet. */
const missing = (item) => (/youtube\.com|youtu\.be|rutube\.ru/i.test(item.video_url || '') ? props.texts.preview_pending : props.texts.no_preview)

const errors = ref([])
const progress = reactive({ total: 0, done: 0 })
const uploading = computed(() => progress.done < progress.total)

const isVideo = (file) => /\.(mp4|webm)$/i.test(file.name)

/** Sends a file and says where it was stored; null when it was not. */
async function send(file) {
    const video = isVideo(file)
    const max = video ? props.videoMaxSize : props.imageMaxSize

    if (file.size > max * 1024) {
        errors.value.push(fill(props.texts.too_big, { name: file.name, max: Math.round(max / 102.4) / 10 }))

        return null
    }

    const body = new FormData()
    const failed = fill(props.texts.upload_failed, { name: file.name })
    body.append('file', file)

    try {
        const response = await fetch(video ? props.videoUploadUrl : props.uploadUrl, { method: 'POST', body, headers: ajaxHeaders() })

        if (!response.ok) {
            errors.value.push(`${file.name}: ${await responseErrorMessage(response, failed)}`)

            return null
        }

        const result = await response.json()

        // A full address comes from a remote upload disk; the address of a
        // local one is kept without the host.
        return source(/^https?:\/\//i.test(result.url || '') ? result.url : result.path)
    } catch {
        errors.value.push(failed)

        return null
    }
}

/** Adds the files as new items, in the order they were chosen. */
async function add(files) {
    if (locked.value || !files.length) return

    if (!uploading.value) {
        errors.value = []
        progress.total = 0
        progress.done = 0
    }

    const wanted = files.filter((file) => file.type.startsWith('image/') || isVideo(file))
    files.filter((file) => !wanted.includes(file)).forEach((file) => errors.value.push(fill(props.texts.upload_failed, { name: file.name })))

    // Files still on their way take their places too.
    const room = Math.max(0, props.maxItems - current.length - (progress.total - progress.done))
    const queue = wanted.slice(0, room)

    if (queue.length < wanted.length) {
        errors.value.push(fill(props.texts.limit, { max: props.maxItems }))
    }

    progress.total += queue.length

    const results = new Array(queue.length)
    let next = 0
    let added = 0

    async function work() {
        while (next < queue.length) {
            const index = next++
            const address = await send(queue[index])

            results[index] = address && blank(isVideo(queue[index]) ? { video_file: address } : { image: address })
            progress.done++

            const ready = []

            while (added < queue.length && results[added] !== undefined) {
                if (results[added]) ready.push(results[added])
                added++
            }

            if (ready.length) put([...current, ...ready])
        }
    }

    await Promise.all(Array.from({ length: PARALLEL }, work))
}

function choose(event) {
    const files = Array.from(event.target.files)
    event.target.value = ''
    add(files)
}

async function preview(item, event) {
    const file = event.target.files[0]
    event.target.value = ''

    if (!file) return

    errors.value = []
    const address = await send(file)

    // The list may have changed while the picture was on its way.
    const index = current.findIndex((one) => one.id === item.id && one.video_url === item.video_url && one.video_file === item.video_file)

    if (address && index !== -1) set(index, { image: address })
}

const link = ref('')

function addLink() {
    const address = link.value.trim()

    if (locked.value || !address || current.length >= props.maxItems) return

    put([...current, blank({ video_url: address })])
    link.value = ''
}

function move(from, to) {
    if (to < 0 || to >= current.length || from === to) return

    const list = [...current]
    list.splice(to, 0, ...list.splice(from, 1))
    put(list)
}

const root = ref(null)

/** Moves an item with its button and keeps the focus on it. */
async function step(index, by, direction) {
    move(index, index + by)
    await nextTick()

    const card = root.value.querySelector(`[data-album-item="${index + by}"]`)
    const button = card?.querySelector(`[data-move="${direction}"]:not(:disabled)`) || card?.querySelector('[data-move]:not(:disabled)')
    button?.focus()
}

const dragged = ref(null)

function drag(index, event) {
    dragged.value = index
    event.dataTransfer.effectAllowed = 'move'
    event.dataTransfer.setData('text/plain', String(index))
}

/** A card dragged onto another takes its place; files dropped are added. */
function drop(index, event) {
    // A dragged picture may count as a file too, so the card comes first.
    if (dragged.value !== null) {
        if (index !== null && !locked.value) move(dragged.value, index)
        dragged.value = null

        return
    }

    add(Array.from(event.dataTransfer.files))
}

const photoInput = ref(null)
const videoInput = ref(null)
const input = 'w-full rounded-md border border-field bg-surface px-3 py-2 text-sm text-fg shadow-sm focus:border-focus focus:ring-focus disabled:bg-surface-alt'
</script>

<template>
    <div ref="root" class="album-items-field space-y-4" dusk="album-items" @dragover.prevent @drop.prevent="drop(null, $event)">
        <p class="text-sm font-medium text-fg">{{ label }}</p>

        <div v-if="!locked" class="space-y-3">
            <div class="flex flex-wrap gap-2">
                <AdminButton type="button" variant="outline" size="sm" dusk="album-add-photos" @click="photoInput.click()">{{ texts.add_photos }}</AdminButton>
                <AdminButton type="button" variant="outline" size="sm" dusk="album-add-video" @click="videoInput.click()">{{ texts.add_video_file }}</AdminButton>
                <input ref="photoInput" type="file" accept="image/*" multiple class="hidden" dusk="album-photo-input" @change="choose" />
                <input ref="videoInput" type="file" accept="video/mp4,video/webm,.mp4,.webm" multiple class="hidden" dusk="album-video-input" @change="choose" />
            </div>

            <div class="flex flex-wrap items-end gap-2">
                <label class="block min-w-0 flex-1 text-sm text-fg">
                    {{ texts.link_label }}
                    <input v-model="link" type="url" placeholder="https://" :class="input" dusk="album-link" @keydown.enter.prevent="addLink" />
                </label>
                <AdminButton type="button" variant="outline" size="sm" dusk="album-add-link" @click="addLink">{{ texts.add_link }}</AdminButton>
            </div>

            <p class="rounded-md border-2 border-dashed border-field p-4 text-center text-sm text-muted">{{ texts.drop_hint }}</p>
        </div>

        <p v-if="uploading" class="text-sm text-fg" role="status" dusk="album-progress">{{ fill(texts.uploading, { done: progress.done, total: progress.total }) }}</p>

        <ul v-if="errors.length" class="list-disc pl-5 text-sm text-danger" role="alert" dusk="album-errors">
            <li v-for="(message, index) in errors" :key="index">{{ message }}</li>
        </ul>

        <p v-if="!items.length" class="text-sm text-muted" dusk="album-empty">{{ texts.empty }}</p>

        <ol v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="(item, index) in items"
                :key="index"
                :data-album-item="index"
                :dusk="`album-item-${index}`"
                class="flex flex-col gap-2 rounded-md border border-line bg-surface p-2"
                @drop.prevent.stop="drop(index, $event)"
            >
                <div
                    class="relative flex aspect-[4/3] items-center justify-center overflow-hidden rounded bg-off"
                    :class="locked ? '' : 'cursor-move'"
                    :draggable="!locked"
                    :dusk="`album-drag-${index}`"
                    @dragstart="drag(index, $event)"
                    @dragend="dragged = null"
                >
                    <img v-if="item.image" :src="source(item.image)" :alt="captions(item)[language] || `${texts[kind(item)]} ${index + 1}`" class="h-full w-full object-cover" />
                    <span v-else class="p-3 text-center text-sm text-off-fg">{{ missing(item) }}</span>
                    <span class="absolute left-1 top-1 rounded border border-field bg-surface px-2 py-0.5 text-xs font-medium text-fg">{{ index + 1 }}. {{ texts[kind(item)] }}</span>
                </div>

                <a v-if="item.video_url || item.video_file" :href="item.video_url || source(item.video_file)" target="_blank" rel="noopener" class="break-all text-xs text-accent underline">
                    {{ item.video_url || item.video_file }}
                </a>

                <label class="block text-sm text-fg">
                    {{ texts.caption }}<template v-if="languages.length > 1"> ({{ language.toUpperCase() }})</template>
                    <input type="text" maxlength="1000" :class="input" :dusk="`album-caption-${index}`" :value="captions(item)[language] || ''" :disabled="locked" @input="caption(index, $event.target.value)" />
                </label>

                <div v-if="!locked" class="mt-auto flex flex-wrap gap-2">
                    <template v-if="item.video_url || item.video_file">
                        <label class="inline-flex cursor-pointer items-center rounded-md border border-field bg-surface px-2.5 py-1.5 text-xs font-medium text-fg focus-within:ring-2 focus-within:ring-focus hover:bg-hover">
                            {{ item.image ? texts.preview_replace : texts.preview_upload }}
                            <input type="file" accept="image/*" class="sr-only" :dusk="`album-preview-${index}`" @change="preview(item, $event)" />
                        </label>
                        <AdminButton v-if="item.image" type="button" variant="outline" size="sm" :dusk="`album-preview-remove-${index}`" @click="set(index, { image: null })">{{ texts.preview_remove }}</AdminButton>
                    </template>
                    <AdminButton type="button" variant="outline" size="sm" data-move="up" :dusk="`album-up-${index}`" :disabled="index === 0" :aria-label="`${texts.up}: ${index + 1}`" :title="texts.up" @click="step(index, -1, 'up')">↑</AdminButton>
                    <AdminButton type="button" variant="outline" size="sm" data-move="down" :dusk="`album-down-${index}`" :disabled="index === items.length - 1" :aria-label="`${texts.down}: ${index + 1}`" :title="texts.down" @click="step(index, 1, 'down')">↓</AdminButton>
                    <AdminButton type="button" variant="outline" size="sm" :dusk="`album-remove-${index}`" :aria-label="`${texts.remove}: ${index + 1}`" @click="put(current.filter((one, at) => at !== index))">{{ texts.remove }}</AdminButton>
                </div>
            </li>
        </ol>

        <p class="text-sm text-muted" dusk="album-count">{{ fill(texts.count, { count: items.length, max: maxItems }) }}</p>
        <p v-if="hint && !error" class="text-sm text-muted">{{ hint }}</p>
        <p v-if="error" class="text-sm text-danger" data-error>{{ error }}</p>
    </div>
</template>
