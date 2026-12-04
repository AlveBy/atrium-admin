<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { nextTick, onBeforeUnmount, ref } from 'vue'
import { router } from '@inertiajs/vue3'

/*
 * A button that opens a short menu: "More" above a list, "⋯" on a row.
 *
 * The menu is drawn over the page, not inside its parent: a row near the
 * bottom of a scrolled table would otherwise cut it off. ↑ and ↓ move between
 * the items, Esc or a click beside it closes it and gives the focus back to
 * the button. Items are the default slot: links or buttons with
 * role="menuitem"; `close` is passed to it for buttons that act in place.
 */
defineOptions({ inheritAttrs: false })

const props = defineProps({
    // What the button says to a screen reader when it shows only an icon.
    label: { type: String, required: true },
    // Where the menu lines up with the button.
    align: { type: String, default: 'right' },
})

const open = ref(false)
const button = ref(null)
const menu = ref(null)
const place = ref({})

const items = () => [...(menu.value?.querySelectorAll('[role="menuitem"]') || [])]

const position = () => {
    const box = button.value.getBoundingClientRect()
    const below = window.innerHeight - box.bottom
    const side = props.align === 'right' ? { right: `${window.innerWidth - box.right}px` } : { left: `${box.left}px` }

    // Too close to the bottom of the window: it opens upwards.
    place.value = below < 240 && box.top > below
        ? { ...side, bottom: `${window.innerHeight - box.top + 4}px` }
        : { ...side, top: `${box.bottom + 4}px` }
}

const close = (focus = true) => {
    if (!open.value) return
    open.value = false
    window.removeEventListener('scroll', onScroll, true)
    window.removeEventListener('resize', onScroll)
    if (focus) button.value?.focus()
}

const onScroll = () => close(false)

const toggle = async () => {
    if (open.value) {
        close()

        return
    }

    position()
    open.value = true
    window.addEventListener('scroll', onScroll, true)
    window.addEventListener('resize', onScroll)
    await nextTick()
    items()[0]?.focus()
}

const move = (step) => {
    const list = items()
    const at = list.indexOf(document.activeElement)
    list[(at + step + list.length) % list.length]?.focus()
}

// A visit closes it: the page under it changes.
const stop = router.on('navigate', () => close(false))
onBeforeUnmount(() => {
    stop()
    close(false)
})

defineExpose({ close })
</script>

<template>
    <button
        ref="button"
        type="button"
        aria-haspopup="menu"
        :aria-expanded="open ? 'true' : 'false'"
        :aria-label="$slots.button ? null : label"
        :title="$slots.button ? null : label"
        v-bind="$attrs"
        @click="toggle"
        @keydown.down.prevent="open || toggle()"
    >
        <slot name="button">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <circle cx="5" cy="12" r="1.75" /><circle cx="12" cy="12" r="1.75" /><circle cx="19" cy="12" r="1.75" />
            </svg>
        </slot>
    </button>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-40" data-menu-backdrop @click="close()" />
        <div
            v-if="open"
            ref="menu"
            role="menu"
            :aria-label="label"
            data-menu
            class="fixed z-50 min-w-48 rounded-lg border border-line bg-surface py-1 text-sm text-fg shadow-lg"
            :style="place"
            @keydown.down.prevent="move(1)"
            @keydown.up.prevent="move(-1)"
            @keydown.esc.prevent="close()"
            @keydown.tab="close(false)"
        >
            <slot :close="close" />
        </div>
    </Teleport>
</template>
