/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { nextTick, onBeforeUnmount, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import { t } from './i18n'

/**
 * The keyboard and the way out of a record form: ⌘S (Ctrl+S) saves it, and
 * leaving it with edits not saved asks first, whether by a link of the panel
 * or by closing the tab.
 *
 * Only a visit to another page asks: a partial reload (`only`) keeps the form
 * on the screen, and a submit is not a way out.
 */
export function useFormGuard(form, save, readOnly = () => false) {
    // By the key's place as well as its letter: on a Russian layout the
    // letter is "ы", and some keyboards report no letter with Ctrl at all.
    const onKeydown = (event) => {
        const s = event.code === 'KeyS' || event.key?.toLowerCase() === 's'

        if (!(event.metaKey || event.ctrlKey) || event.altKey || !s) return

        event.preventDefault()

        if (!readOnly() && !form.processing) save()
    }

    const onBeforeUnload = (event) => {
        if (!form.isDirty) return

        event.preventDefault()
        event.returnValue = ''
    }

    let stopListening = () => {}

    onMounted(() => {
        settle(form)
        window.addEventListener('keydown', onKeydown)
        window.addEventListener('beforeunload', onBeforeUnload)

        stopListening = router.on('before', (event) => {
            const visit = event.detail.visit

            if (!form.isDirty || visit.method !== 'get' || visit.only?.length) return

            if (!window.confirm(t('resource.form.leave_unsaved'))) event.preventDefault()
        })
    })

    onBeforeUnmount(() => {
        window.removeEventListener('keydown', onKeydown)
        window.removeEventListener('beforeunload', onBeforeUnload)
        stopListening()
    })
}

/**
 * Takes what the form holds once its fields have set themselves up as its
 * saved state. A field may give the values it gets a shape of its own when it
 * opens (keys to drag items by, an empty list of children), and that is not
 * an edit: without this the form would say it has changes nobody made.
 */
export function settle(form) {
    nextTick(() => form.defaults())
}

/** The keys of the shortcut as this computer names them. */
export function saveShortcut() {
    const platform = navigator.userAgentData?.platform || navigator.platform || ''

    return /mac|iphone|ipad/i.test(platform) ? '⌘S' : 'Ctrl+S'
}

/**
 * The errors of a save, one per field in the order of the form, each with the
 * key it came under (`name.de` for the German text of a translatable field).
 * An error under no field of the form comes last, without one.
 */
export function fieldErrors(errors, fields) {
    const left = { ...errors }
    const found = []

    fields.forEach((field) => {
        const key = Object.keys(left).find((name) => name === field.name || name.startsWith(`${field.name}.`))

        if (key === undefined) return

        found.push({ field, key, message: left[key] })
        Object.keys(left).filter((name) => name === field.name || name.startsWith(`${field.name}.`)).forEach((name) => delete left[name])
    })

    return [...found, ...Object.entries(left).map(([key, message]) => ({ field: null, key, message }))]
}

/** Scroll a field of the form into view and put the cursor in it. */
export function focusField(name) {
    const wrapper = document.querySelector(`[data-field="${CSS.escape(name)}"]`)

    if (!wrapper) return

    const input = wrapper.querySelector('input:not([type="hidden"]), textarea, select, [contenteditable="true"], button')

    wrapper.scrollIntoView({ block: 'center' })
    input?.focus({ preventScroll: true })
}
