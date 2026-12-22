/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { ajaxHeaders, responseErrorMessage } from './csrf'
import { useHistory } from './history'
import { t } from './i18n'

/*
 * What an editor of a draft does, whatever it edits: the document is kept as
 * a draft a moment after each change (kept, not on the site), goes to the site
 * only when published, can be undone and done again while the editor is open,
 * and an earlier version opens into it. The page editor and the form editor
 * both stand on it.
 *
 * `props` hold the document (`tree`), what is published, the `base` it was
 * started from, the `draft`, the `versions` and the `urls` of the steps.
 * `ops` say what a document is: `same(a, b)`, `typed(before, after)` (the
 * words of a step in the history), `locate(document, id)` and, where a
 * document taken from the server needs something added before the editor
 * holds it, `prepare(document)`. `selected` is
 * the editor's ref of the chosen part, `listing` that of its list of versions,
 * `announce(way)` says an undo or redo.
 */
const METHODS = { draft: 'PUT', discard: 'DELETE', publish: 'POST' }
// How long after a change the draft saves itself.
const AFTER = 1000

export function useDraft(props, { selected, listing, announce, ops }) {
    const { same, typed, locate, prepare = (document) => document } = ops

    const tree = ref(props.tree)
    // The tree as it is kept: the draft, or what is published.
    const saved = ref(props.tree)
    const published = ref(props.published)
    const base = ref(props.base)
    const draft = ref(props.draft)
    const versions = ref(props.versions)

    const failed = ref(null)
    const problem = ref('')
    const notice = ref('')
    const busy = ref(null)
    // A step the server refused because someone else was faster: { step, message }.
    const conflict = ref(null)
    const past = useHistory()
    // Why the draft did not save itself: 'failed', 'offline', or null.
    const unkept = ref(null)

    const dirty = computed(() => !same(tree.value, saved.value))
    const publishable = computed(() => dirty.value || draft.value !== null || !same(tree.value, published.value))

    const date = (at) => new Date(at).toLocaleString((usePage().props.locale || 'en').replace('_', '-'), { dateStyle: 'medium', timeStyle: 'short' })

    // A sign and words for each state: no state is told by colour.
    const status = computed(() => {
        if (unkept.value) return { key: unkept.value, sign: '⚠', text: t(`builder.status.${unkept.value}`) }

        if (dirty.value) return { key: 'saving', sign: '⟳', text: t('builder.status.saving') }

        if (draft.value) {
            const { at, author } = draft.value

            return { key: 'draft', sign: '◐', text: t(author ? 'builder.status.draft_by' : 'builder.status.draft', { date: date(at), author }) }
        }

        return { key: 'published', sign: '✓', text: t('builder.status.published') }
    })

    // A tree put back by undo or redo is not a step of its own.
    let travelling = false

    watch(tree, (next, before) => {
        failed.value = null
        problem.value = ''
        notice.value = ''
        unkept.value = null

        if (!travelling && !same(next, before)) {
            past.record(before, typed(before, next))
        }

        travelling = false
        later()
    })

    function refuse(answer) {
        const errors = Object.values(answer.errors ?? {}).flat()

        problem.value = errors.length ? errors.join(' ') : (answer.message || t('builder.failed'))
        failed.value = answer.node ?? null

        if (failed.value) {
            selected.value = failed.value
        }
    }

    /** Opens a tree in the editor; what was selected stays so if it is there. */
    function open(next) {
        tree.value = prepare(next)

        if (selected.value && !locate(next, selected.value)) {
            selected.value = null
        }
    }

    function finished(step, sent, answer) {
        if (step === 'draft') {
            draft.value = answer.draft
            saved.value = sent
        } else {
            open(answer.tree)
            saved.value = answer.tree
            published.value = answer.published
            base.value = answer.base
            draft.value = null
            versions.value = answer.versions
        }
    }

    /** Sends one step to the server: 'done', or why not ('conflict', 'failed', 'offline'). */
    async function request(step, force) {
        const sent = tree.value

        conflict.value = null

        try {
            const response = await fetch(props.urls[step], {
                method: METHODS[step],
                headers: ajaxHeaders({ 'Content-Type': 'application/json' }),
                body: JSON.stringify({
                    draft: draft.value?.id ?? null,
                    force,
                    ...(step === 'discard' ? {} : { tree: sent ?? null, base: base.value }),
                }),
            })

            if (response.status === 409) {
                conflict.value = { step, message: (await response.json()).message }

                return 'conflict'
            }

            if (response.status === 422) {
                refuse(await response.json())
            } else if (!response.ok) {
                problem.value = await responseErrorMessage(response, t('builder.failed'))
            } else {
                finished(step, sent, await response.json())

                return 'done'
            }
        } catch {
            problem.value = t('builder.failed')

            return 'offline'
        }

        return 'failed'
    }

    // The draft saving itself: the wait after a change, the request under way, and
    // whether another person's draft waits for an answer before anything is saved.
    let timer = null
    let keeping = null
    let asked = false

    function later() {
        clearTimeout(timer)

        if (dirty.value && !asked) {
            timer = setTimeout(keep, AFTER)
        }
    }

    async function keep(force = false) {
        clearTimeout(timer)
        await keeping

        if (!dirty.value && !force) return

        // Another try: what the last one said is done with. What publishing said stays.
        if (unkept.value) {
            unkept.value = null
            problem.value = ''
            failed.value = null
        }

        keeping = request('draft', force)
        const outcome = await keeping
        keeping = null
        asked = outcome === 'conflict'

        if (outcome === 'done') {
            // What was changed while it was on its way.
            later()
        } else {
            unkept.value = outcome === 'offline' ? 'offline' : 'failed'
        }
    }

    /** Publishes or discards: after the draft under way, which names the one the server now holds. */
    async function send(step, force = false) {
        if (step === 'draft') return keep(force)

        busy.value = step
        notice.value = ''
        clearTimeout(timer)
        await keeping
        failed.value = null
        problem.value = ''

        const outcome = await request(step, force)
        busy.value = null

        if (outcome === 'done') {
            asked = false
            unkept.value = null
            // After the tree has settled: a change to it clears the notice.
            await Promise.resolve()
            notice.value = t(`builder.notices.${step}`)
        } else if (outcome === 'conflict') {
            // Nothing saves itself over the question asked.
            asked = true
            unkept.value = dirty.value ? 'failed' : null
        } else {
            later()
        }
    }

    function travel(way) {
        if (busy.value !== null || !(way === 'undo' ? past.canUndo : past.canRedo).value) return

        travelling = true
        open(past[way](tree.value))
        announce(way === 'undo' ? 'undone' : 'redone')
    }

    async function openVersion(version) {
        busy.value = 'version'
        listing.value = false

        try {
            const response = await fetch(version.url, { headers: ajaxHeaders() })

            if (!response.ok) {
                problem.value = await responseErrorMessage(response, t('builder.failed'))
                return
            }

            open((await response.json()).tree)
            await Promise.resolve()
            notice.value = t('builder.notices.version')
        } catch {
            problem.value = t('builder.failed')
        } finally {
            busy.value = null
        }
    }

    // Leaving with changes not kept asks first.
    let leaving = false

    function warn(event) {
        if (dirty.value && !leaving) {
            event.preventDefault()
            event.returnValue = ''
        }
    }

    /** The editor again, with what the server holds now. */
    function reload() {
        leaving = true
        router.visit(window.location.href, { preserveState: false, preserveScroll: true, replace: true })
    }

    let stopAsking = null

    onMounted(() => {
        window.addEventListener('beforeunload', warn)
        stopAsking = router.on('before', (event) => {
            if (dirty.value && !leaving && !window.confirm(t('builder.leave'))) {
                event.preventDefault()
            }
        })
    })

    onBeforeUnmount(() => {
        clearTimeout(timer)
        window.removeEventListener('beforeunload', warn)
        stopAsking?.()
    })

    return {
        tree, saved, published, base, draft, versions,
        failed, problem, notice, busy, conflict, unkept, past,
        dirty, publishable, status,
        date, keep, send, travel, open, openVersion, reload,
    }
}
