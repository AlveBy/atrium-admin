<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { ajaxHeaders, responseErrorMessage } from '../../../Support/csrf'
import { t } from '@atrium/Support/i18n'

/*
 * The page as the site draws it: the server renders the tree of the editor
 * with the theme, and a frame shows the result. The part under the pointer is
 * framed and named, a click picks it; links and forms of the page do nothing
 * here, and its scripts do not run (the server forbids them). The frame is as
 * wide as the chosen screen, so the page lays itself out as it would there.
 * As the canvas of the editor it takes the height of the window.
 */
const props = defineProps({
    url: { type: String, required: true },
    tree: { type: [Object, Array, String], default: null },
    language: { type: String, required: true },
    selected: { type: String, default: null },
    screen: { type: String, default: 'desktop' },
    // The name of a node by its id: "Section 2", "Text".
    nameOf: { type: Function, required: true },
    canvas: { type: Boolean, default: false },
})

const emit = defineEmits(['select', 'drawn'])

/**
 * The width of the page drawn for each screen; a smaller frame shows it scaled
 * down. A desktop is as wide as the frame, and never narrow enough to count as
 * a tablet (builder/layout.css of the theme).
 */
const PAGES = { desktop: 1100, tablet: 768, phone: 375 }
const PAUSE = 400
const NODES = '[data-block-id], [data-column-id], [data-section-id]'
// What the pointer is over, what is selected and the section around it: a
// dashed, a solid and a dotted frame, each with its name in words, so that no
// mark is told by colour. A white ring on both sides keeps the frame apart
// from any colour of the page; a section is framed inside its edges, which
// may be those of the window. Names stand above what they name, on the left
// for a block or a column and on the right for a section, so that neither
// covers the page nor the other.
const MARKS = `
[data-section-id], [data-column-id], [data-block-id] { cursor: pointer; }
[data-builder-hover], [data-builder-parent], [data-builder-selected] { position: relative; z-index: 1; outline: 2px dotted #3046C5; outline-offset: 2px; box-shadow: 0 0 0 6px #ffffff; }
[data-builder-hover] { outline-style: dashed; }
[data-builder-selected] { z-index: 2; outline-style: solid; }
[data-section-id][data-builder-hover], [data-section-id][data-builder-parent], [data-section-id][data-builder-selected] { outline-offset: -4px; box-shadow: inset 0 0 0 8px #ffffff; }
[data-builder-hover]::before, [data-builder-parent]::before, [data-builder-selected]::before { position: absolute; bottom: calc(100% + 8px); left: -6px; z-index: 2147483647; padding: 2px 8px; border-radius: 6px; font: 600 12px/16px Inter, system-ui, sans-serif; white-space: nowrap; pointer-events: none; }
[data-section-id][data-builder-hover]::before, [data-section-id][data-builder-parent]::before, [data-section-id][data-builder-selected]::before { bottom: calc(100% + 4px); left: auto; right: 0; }
[data-builder-parent]::before { content: attr(data-builder-parent); background: #ffffff; color: #3F4652; border: 1px solid #868D99; font-weight: 500; }
[data-builder-hover]::before { content: attr(data-builder-hover); background: #EEF1FD; color: #24379E; border: 1px dashed #3046C5; }
[data-builder-selected]::before { content: "\\2713  " attr(data-builder-selected); background: #3046C5; color: #ffffff; box-shadow: 0 0 0 2px #ffffff; }
`
// How much of a section's heading its name takes.
const HEADING = 40

const box = ref(null)
const frame = ref(null)
const html = ref('')
const state = ref('loading')
const error = ref('')
const width = ref(PAGES.desktop)

const page = computed(() => (props.screen === 'desktop' ? Math.max(width.value, PAGES.desktop) : PAGES[props.screen]))
const scale = computed(() => Math.min(1, width.value / page.value))
const size = computed(() => ({
    width: `${page.value}px`,
    height: `${100 / scale.value}%`,
    left: `${Math.max(0, (width.value - page.value * scale.value) / 2)}px`,
    transform: `scale(${scale.value})`,
}))

let timer = null
let request = null
let scrolled = 0
let observer = null

async function draw() {
    request?.abort()
    const mine = new AbortController()
    request = mine

    try {
        const response = await fetch(props.url, {
            method: 'POST',
            headers: ajaxHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ tree: props.tree ?? null, language: props.language }),
            signal: mine.signal,
        })

        if (!response.ok) {
            throw new Error(await responseErrorMessage(response, t('builder.preview.failed')))
        }

        const page = await response.text()

        if (mine !== request) return

        error.value = ''

        // The same page again: the frame stays, and tells of no load.
        if (page === html.value) {
            state.value = 'ready'
            return
        }

        scrolled = frame.value?.contentWindow?.scrollY ?? 0
        html.value = page
    } catch (problem) {
        if (mine !== request) return

        error.value = problem instanceof TypeError ? t('builder.preview.failed') : problem.message
        state.value = 'failed'
    }
}

function schedule() {
    state.value = 'loading'
    clearTimeout(timer)
    timer = setTimeout(draw, PAUSE)
}

const idOf = (node) => node.dataset.blockId ?? node.dataset.columnId ?? node.dataset.sectionId

/** The name of a node of the page; a section adds the start of its first heading. */
function nameOfNode(node) {
    const name = props.nameOf(idOf(node))
    const heading = node.dataset.blockId === undefined && node.dataset.columnId === undefined
        ? node.querySelector('h1, h2, h3, h4')?.textContent.replace(/\s+/g, ' ').trim()
        : ''

    if (!name || !heading) return name

    return `${name} · ${heading.length > HEADING ? `${heading.slice(0, HEADING - 1).trimEnd()}…` : heading}`
}

function picked(event) {
    event.preventDefault()
    event.stopPropagation()

    const node = event.target.closest?.(NODES)

    if (node) {
        emit('select', idOf(node))
    }
}

/** Frames the node under the pointer, unless it is the selected one. */
function hover(node) {
    frame.value?.contentDocument?.querySelector('[data-builder-hover]')?.removeAttribute('data-builder-hover')

    const name = node && !node.hasAttribute('data-builder-selected') ? nameOfNode(node) : ''

    if (name) {
        node.setAttribute('data-builder-hover', name)
    }
}

function mark(show) {
    const view = frame.value?.contentWindow
    const page = frame.value?.contentDocument
    if (!view || !page) return

    for (const node of page.querySelectorAll('[data-builder-selected], [data-builder-parent]')) {
        node.removeAttribute('data-builder-selected')
        node.removeAttribute('data-builder-parent')
    }

    if (!props.selected) return

    const id = CSS.escape(props.selected)
    const node = page.querySelector(`[data-block-id="${id}"], [data-column-id="${id}"], [data-section-id="${id}"]`)
    if (!node) return

    node.removeAttribute('data-builder-hover')
    node.setAttribute('data-builder-selected', t('builder.preview.selected', { place: nameOfNode(node) }))

    const section = node.dataset.sectionId === undefined ? node.closest('[data-section-id]') : null
    section?.setAttribute('data-builder-parent', nameOfNode(section))

    // The frame scrolls, not the editor around it.
    const place = node.getBoundingClientRect()

    if (show && (place.top < 0 || place.top > view.innerHeight - 60)) {
        view.scrollBy(0, place.top - 40)
    }
}

function loaded() {
    const page = frame.value?.contentDocument
    if (!page || !html.value) return

    const style = page.createElement('style')
    style.textContent = MARKS
    page.head.appendChild(style)

    page.addEventListener('click', picked, true)
    page.addEventListener('auxclick', picked, true)
    page.addEventListener('mouseover', (event) => hover(event.target.closest?.(NODES) ?? null))
    page.addEventListener('mouseout', (event) => event.relatedTarget || hover(null))
    page.addEventListener('submit', (event) => event.preventDefault(), true)

    frame.value.contentWindow.scrollTo(0, scrolled)
    emit('drawn', [...page.querySelectorAll('[data-block-id]')].map((node) => node.dataset.blockId))
    mark(false)
    state.value = 'ready'
}

watch(() => [JSON.stringify(props.tree ?? null), props.language], schedule)
watch(() => props.selected, () => mark(true))

onMounted(() => {
    observer = new ResizeObserver(([entry]) => { width.value = entry.contentRect.width || PAGES.desktop })
    observer.observe(box.value)
    draw()
})

onBeforeUnmount(() => {
    clearTimeout(timer)
    request?.abort()
    request = null
    observer?.disconnect()
})
</script>

<template>
    <section :aria-label="t('builder.preview.title')" :aria-busy="state === 'loading' ? 'true' : 'false'" dusk="builder-preview" :data-state="state">
        <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-sm font-semibold text-fg">{{ t('builder.preview.title') }}</h2>
            <p class="text-sm text-muted" role="status">
                <template v-if="state === 'loading'">⟳ {{ t('builder.preview.updating') }}</template>
                <template v-else-if="state === 'ready'">{{ t('builder.preview.hint') }}</template>
            </p>
        </div>

        <p v-if="state === 'failed'" role="alert" class="mb-2 rounded-md border-2 border-danger bg-danger-soft px-3 py-2 text-sm font-medium text-danger-soft-fg" dusk="builder-preview-error">⚠ {{ error }}</p>

        <div ref="box" class="relative overflow-hidden rounded-md border border-field bg-surface" :class="canvas ? 'h-[calc(100vh-13rem)] min-h-[28rem]' : 'h-[75vh]'">
            <iframe
                ref="frame"
                :srcdoc="html"
                :style="size"
                :title="t('builder.preview.title')"
                sandbox="allow-same-origin allow-scripts"
                class="absolute top-0 origin-top-left border-0"
                :class="screen === 'desktop' ? '' : 'ring-1 ring-field'"
                dusk="builder-frame"
                :data-screen="screen"
                @load="loaded"
            />
        </div>
    </section>
</template>
