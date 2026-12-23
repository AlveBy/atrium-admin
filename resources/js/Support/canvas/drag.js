/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { ref } from 'vue'
import { t } from '../i18n'

/*
 * A drag followed with the pointer, not with the browser's drag and drop, so
 * that one drag runs from the editor around the frame into the frame, and on
 * touch screens alike. It starts on a press of a library item or a handle,
 * moves nothing until the pointer has gone a few pixels (so a press stays a
 * click), shows a ghost with the name of what is dragged, scrolls the frame
 * at its edges and stops on Escape. Where it would land is the editor's to
 * say: `aim` draws that in the frame and keeps it in `drag.target`; `drop`
 * is told what was dragged when the pointer is let go over a live drag; the
 * aim may set `drag.say` to put its own words in the status line.
 */

/** The marks a drag leaves in the frame, taken away when it ends. */
const MARKS = ['data-builder-dragging', 'data-builder-target', 'data-builder-lifted']

/**
 * `frame` and `scale` are the canvas's; `enabled()` tells whether dragging is
 * allowed now; `before()` runs on a press (the editor ends any writing);
 * `lifted(page, id, drag)` gives the node of a dragged item, to be faded.
 */
export function useDrag({ frame, scale, enabled, before, aim, drop, lifted }) {
    // The words for the status line while a drag is on.
    const dragging = ref('')
    let drag = null
    let spent = false

    /**
     * Starts following the pointer pressed on a type of the library or on the
     * handle of an item. The element pressed keeps the pointer, over the frame
     * and outside it.
     */
    function lift(event, what) {
        if (event.button !== 0 || drag || !enabled()) return

        before()

        const stop = new AbortController()
        const { signal } = stop
        const el = event.currentTarget

        el.setPointerCapture?.(event.pointerId)
        drag = { ...what, el, stop, pointer: event.pointerId, x: event.clientX, y: event.clientY, live: false, target: null, edge: 0, last: null }

        // Both documents are listened to: the pointer is let go over either, and the one it is over gets its events.
        for (const page of [document, frame.value.contentDocument]) {
            page.addEventListener('pointermove', follow, { signal, capture: true })
            page.addEventListener('pointerup', release, { signal, capture: true })
            page.addEventListener('pointercancel', () => cancel(), { signal, capture: true })
            // Caught first, so that the Escape of a drag is not also the editor's.
            page.addEventListener('keydown', cancelOnEscape, { signal, capture: true })
        }
    }

    function cancelOnEscape(event) {
        if (event.key !== 'Escape') return

        event.preventDefault()
        cancel()
    }

    /** Where an event of the drag is: in the frame's own pixels, and in those of the editor, whichever document it came from. */
    function whereIs(event) {
        const box = frame.value.getBoundingClientRect()

        return event.target.ownerDocument === document
            ? { fx: (event.clientX - box.left) / scale.value, fy: (event.clientY - box.top) / scale.value, px: event.clientX, py: event.clientY }
            : { fx: event.clientX, fy: event.clientY, px: box.left + event.clientX * scale.value, py: box.top + event.clientY * scale.value }
    }

    function follow(event) {
        if (!drag.live) {
            if (Math.hypot(event.clientX - drag.x, event.clientY - drag.y) < 4) return

            start()
        }

        drag.last = event
        track(whereIs(event))
    }

    function start() {
        const page = frame.value.contentDocument

        drag.live = true
        drag.ghost = document.createElement('div')
        drag.ghost.setAttribute('aria-hidden', 'true')
        drag.ghost.className = 'pointer-events-none fixed left-0 top-0 z-[60] overflow-hidden text-ellipsis whitespace-nowrap rounded-md border-2 border-accent bg-surface px-2.5 py-1 text-sm font-medium text-fg shadow-lg'
        drag.ghost.textContent = `✥ ${drag.label}`
        document.body.appendChild(drag.ghost)

        // A page inside a frame takes the pointer from the element that holds it: over the frame, a sheet of the editor's own keeps it.
        if (!drag.inside) {
            const box = frame.value.getBoundingClientRect()

            drag.cover = document.createElement('div')
            drag.cover.setAttribute('aria-hidden', 'true')
            drag.cover.style.cssText = `position:fixed;z-index:55;left:${box.left}px;top:${box.top}px;width:${box.width}px;height:${box.height}px;cursor:grabbing`
            document.body.appendChild(drag.cover)
        }

        page.documentElement.setAttribute('data-builder-dragging', '')
        page.querySelector('[data-builder-hover]')?.removeAttribute('data-builder-hover')
        lifted(page, drag.id, drag)?.setAttribute('data-builder-lifted', '')
        dragging.value = t('builder.canvas.dragging', { name: drag.label })
        drag.timer = setInterval(() => {
            if (drag.edge) {
                frame.value.contentWindow.scrollBy(0, drag.edge)
                track(whereIs(drag.last))
            }
        }, 30)
    }

    /** Moves the ghost, sets the scrolling at the frame's edges, clears the last aim and has the editor aim again. */
    function track(point) {
        const page = frame.value.contentDocument
        const view = frame.value.contentWindow

        // The name follows the pointer but stays inside the frame it is dragged in (the window, when it comes from outside), cut with an ellipsis where it is longer.
        const room = drag.inside ? frame.value.getBoundingClientRect() : { left: 0, top: 0, right: window.innerWidth, bottom: window.innerHeight }

        drag.ghost.style.maxWidth = `${Math.max(80, room.right - room.left - 16)}px`

        const x = Math.max(room.left + 8, Math.min(point.px + 12, room.right - drag.ghost.offsetWidth - 8))
        const y = Math.max(room.top + 8, Math.min(point.py + 12, room.bottom - drag.ghost.offsetHeight - 8))

        drag.ghost.style.transform = `translate(${x}px, ${y}px)`
        drag.edge = point.fy < 48 ? -14 : point.fy > view.innerHeight - 48 ? 14 : 0
        page.querySelector('[data-builder-target]')?.removeAttribute('data-builder-target')
        page.querySelector('[data-builder-drop]')?.remove()
        drag.target = null

        aim(point, drag)

        // What the aim has to say of the drag replaces the words that tell it is on.
        if (drag.say) dragging.value = drag.say
    }

    function release() {
        const done = drag

        stop()

        if (!done.live) return

        spent = true
        setTimeout(() => { spent = false })

        drop(done)
    }

    function cancel() {
        if (!drag) return

        const live = drag.live

        stop()
        spent = live
        setTimeout(() => { spent = false })
    }

    function stop() {
        const page = frame.value?.contentDocument

        drag.stop.abort()
        clearInterval(drag.timer)
        drag.ghost?.remove()
        drag.cover?.remove()

        for (const mark of MARKS) {
            page?.querySelectorAll(`[${mark}]`).forEach((node) => node.removeAttribute(mark))
        }

        page?.querySelector('[data-builder-drop]')?.remove()

        try {
            drag.el.releasePointerCapture?.(drag.pointer)
        } catch {
            // The pointer is already let go.
        }

        drag = null
        dragging.value = ''
    }

    return {
        dragging,
        lift,
        cancel,
        /** Whether a drag has only just ended: the click that ends it picks nothing. */
        spent: () => spent,
    }
}
