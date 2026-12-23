<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import Sheet from './Sheet.vue'

/*
 * The choice of a field's type, opened by the "+" of the form where it stands:
 * a small menu at the button, or on a phone a sheet from the bottom. The
 * focus goes into it, the arrows walk its items, Esc and a click outside
 * (in the editor or in the frame) close it, and so does scrolling, which
 * would leave it away from its button; the editor puts the focus back on the
 * "+".
 */
const props = defineProps({
    // The words of the place: "The new field goes before …".
    title: { type: String, required: true },
    types: { type: Object, required: true },
    // The button it opens from, in the pixels of the window.
    box: { type: Object, required: true },
    sheet: { type: Boolean, default: false },
    // The documents a click can be made in besides the editor's own: the frame's.
    pages: { type: Function, default: () => [] },
})

const emit = defineEmits(['pick', 'close'])
const root = ref(null)
const place = ref({ left: 0, top: 0, maxHeight: 0 })
let stop = null

/** Under the button and ending at its right edge, above it where the window ends below. */
function settle() {
    const menu = root.value
    const room = window.innerHeight - 16
    const height = Math.min(menu.offsetHeight, room)
    const below = props.box.bottom + 4
    const top = below + height <= window.innerHeight - 8 ? below : Math.max(8, props.box.top - 4 - height)

    place.value = {
        left: Math.max(8, Math.min(props.box.right - menu.offsetWidth, window.innerWidth - menu.offsetWidth - 8)),
        top,
        maxHeight: room,
    }
}

function walk(event) {
    const items = [...root.value.querySelectorAll('[role="menuitem"]')]
    const at = items.indexOf(document.activeElement)
    const to = { ArrowDown: at + 1, ArrowUp: at - 1, Home: 0, End: items.length - 1 }[event.key]

    if (to === undefined) return

    event.preventDefault()
    items[(to + items.length) % items.length]?.focus()
}

onMounted(() => {
    if (!props.sheet) settle()

    nextTick(() => root.value.querySelector('[role="menuitem"]')?.focus())

    const controller = new AbortController()
    const { signal } = controller
    const documents = [document, ...props.pages()]
    const away = (event) => {
        // The "+" of the place the menu is open at closes it itself, by its click.
        if (!root.value.contains(event.target) && !event.target.closest?.('[data-builder-plus]')) emit('close')
    }

    for (const page of documents) {
        page.addEventListener('pointerdown', away, { signal, capture: true })
    }

    // A scroll made to bring the button into sight is over after two frames; what comes later moves the button away from the menu.
    requestAnimationFrame(() => requestAnimationFrame(() => {
        if (signal.aborted) return

        const leave = () => emit('close')

        for (const page of documents) {
            page.addEventListener('scroll', leave, { signal, capture: true })
        }

        window.addEventListener('resize', leave, { signal })
    }))

    stop = controller
})

onBeforeUnmount(() => stop?.abort())
</script>

<template>
    <div ref="root" :class="sheet ? 'contents' : 'fixed z-50 w-64 overflow-y-auto rounded-md border-2 border-field bg-surface p-1 shadow-lg'" :style="sheet ? null : { left: `${place.left}px`, top: `${place.top}px`, maxHeight: `${place.maxHeight}px` }" dusk="form-add-menu" @keydown="walk" @keydown.esc.prevent.stop="emit('close')">
        <component :is="sheet ? Sheet : 'div'" v-bind="sheet ? { title, name: 'form-add', low: true } : {}" @close="emit('close')">
            <p v-if="!sheet" class="px-2 pb-1 pt-1 text-xs font-medium text-muted">{{ title }}</p>
            <div role="menu" :aria-label="title" :class="sheet ? 'grid grid-cols-2 gap-2' : 'flex flex-col'">
                <button
                    v-for="(label, type) in types"
                    :key="type"
                    type="button"
                    role="menuitem"
                    class="rounded-md text-left text-sm font-medium text-fg hover:bg-hover focus:outline-none focus:ring-2 focus:ring-focus"
                    :class="sheet ? 'min-h-11 border-2 border-field px-3' : 'px-2 py-1.5'"
                    :dusk="`form-add-${type}`"
                    @click="emit('pick', type)"
                >{{ label }}</button>
            </div>
        </component>
    </div>
</template>
