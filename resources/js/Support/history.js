/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, shallowRef } from 'vue'

/** How long a pause ends one run of typing. */
const RUN = 1000

/**
 * What the page editor can take back: the trees it held, the latest `limit`
 * of them. Changes under one `run` that follow each other closely are one
 * step, so that a word typed is not a step for every letter.
 */
export function useHistory(limit = 100) {
    const past = shallowRef([])
    const future = shallowRef([])
    let last = null
    let at = 0

    function record(before, run = null) {
        const goesOn = run !== null && run === last && Date.now() - at < RUN

        last = run
        at = Date.now()
        future.value = []

        if (!goesOn) {
            past.value = [...past.value, before].slice(-limit)
        }
    }

    function travel(from, to, current) {
        const tree = from.value[from.value.length - 1]

        from.value = from.value.slice(0, -1)
        to.value = [...to.value, current]
        last = null

        return tree
    }

    return {
        canUndo: computed(() => past.value.length > 0),
        canRedo: computed(() => future.value.length > 0),
        record,
        /** The next change is a step of its own, whatever it changes. */
        cut: () => { last = null },
        /** The tree before this one; ask only when there is one. */
        undo: (current) => travel(past, future, current),
        redo: (current) => travel(future, past, current),
    }
}
