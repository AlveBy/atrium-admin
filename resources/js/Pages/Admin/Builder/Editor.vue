<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, nextTick, onBeforeUnmount, onMounted, provide, ref } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import AdminButton from '../../../Components/Admin/UI/AdminButton.vue'
import AdminModal from '../../../Components/Admin/UI/AdminModal.vue'
import ContentLocaleSwitcher from '../../../Components/Admin/Fields/ContentLocaleSwitcher.vue'
import Workspace from '../../../Components/Admin/Builder/Workspace.vue'
import Preview from '../../../Components/Admin/Builder/Preview.vue'
import FormLayer from '../../../Components/Admin/Builder/FormLayer.vue'
import { publishFormDraft } from '../../../Support/formLayer'
import { useContentLocale } from '../../../Support/contentLocale'
import { locate, same, typed } from '../../../Support/layoutTree'
import { useDraft } from '../../../Support/draft'
import { letterOf } from '../../../Support/shortcut'
import { t } from '../../../Support/i18n'

/*
 * The page editor of a record's layout field. What is edited here saves itself
 * as a draft (kept, not on the site) a moment later, and goes to the site only
 * when published (saved to the record). Every change can be undone and done
 * again while the editor is open. An earlier version opens into the editor, to
 * be published like any other change.
 */
const props = defineProps({
    title: { type: String, required: true },
    adminLabel: { type: String, required: true },
    routeName: { type: String, required: true },
    // The layout field as the form describes it: the block types and their settings.
    field: { type: Object, required: true },
    tree: { type: [Object, Array], default: null },
    published: { type: [Object, Array], default: null },
    // The fingerprint of the published tree this editing started from.
    base: { type: String, required: true },
    // { id, at, author, stale } or null.
    draft: { type: Object, default: null },
    versions: { type: Array, default: () => [] },
    // The record is switched off: publishing does not put it on the site.
    hidden: { type: Boolean, default: false },
    // edit, preview (null without one), draft, discard, publish.
    urls: { type: Object, required: true },
})

// The key that goes with a letter: ⌘ on a Mac.
const COMMAND = /Mac|iPhone|iPad/.test(navigator.platform) ? '⌘' : 'Ctrl'
const KEYS = [
    ['undo', `${COMMAND} Z`],
    ['redo', `${COMMAND} Shift Z`],
    ['keys.copy', `${COMMAND} D`],
    ['keys.delete', 'Delete · Backspace'],
    ['keys.neighbour', '↑ ↓'],
    ['keys.column', '← →'],
    ['keys.move', 'Alt ↑ ↓'],
    ['keys.write', 'Enter'],
    ['keys.out', 'Esc'],
    ['keys.format', `${COMMAND} B · ${COMMAND} I · ${COMMAND} K`],
]

// The canvas (the page edited as the site draws it) or the structure (the
// tree beside a preview); the last one chosen opens next time. Without a
// preview there is only the structure.
const VIEW = 'atrium.builder.view'
const VIEWS = {
    canvas: 'M4 4h16v16H4zM4 9h16M9 9v11',
    outline: 'M9 6h11M9 12h11M9 18h11M4 6h1M4 12h1M4 18h1',
}
const view = ref(props.urls.preview && localStorage.getItem(VIEW) !== 'outline' ? 'canvas' : 'outline')

function choose(next) {
    view.value = next
    localStorage.setItem(VIEW, next)
}

const selected = ref(null)
const drawn = ref(null)
const asking = ref(false)
const listing = ref(false)
const keys = ref(false)
const workspace = ref(null)
// The preview itself; "canvas" is taken, by what the slot says of the view.
const stage = ref(null)

// The editor of another record opened over this one (a form block's form): its address, and what is known of its changes not yet published.
const layer = ref(null)
const pending = ref({})
const publishing = ref(false)
const version = usePage().version

function closeLayer() {
    layer.value = null
    // The button that opened it, which is still where it was.
    nextTick(() => document.querySelector('[data-control="opens"]')?.focus())
}

/** The form's changes go to the site from the page; where that is refused, the form's own editor opens to say why. */
async function publishOpened(target) {
    publishing.value = true

    if (await publishFormDraft(target.url, version)) {
        pending.value = { ...pending.value, [target.url]: false }
        stage.value?.redraw()
        notice.value = t('builder.form.published')
    } else {
        layer.value = target
    }

    publishing.value = false
}

const {
    tree, published, draft, versions, failed, problem, notice, busy, conflict, unkept, past, dirty, publishable, status,
    date, keep, send, travel, open, openVersion, reload,
} = useDraft(props, { selected, listing, announce: (way) => workspace.value.announce(way), ops: { same, typed, locate } })

const { locale, locales, showSwitcher } = useContentLocale(() => [props.field])

provide('formData', computed(() => ({ name: props.title })))
provide('aiModule', props.routeName.replace(/^admin\./, ''))

/**
 * The keys of the editor, pressed in it or in the page of the canvas. Where
 * words are written they are the words' own, and a window over the editor
 * keeps them too.
 */
function pressed(event) {
    if (event.defaultPrevented || busy.value !== null || document.querySelector('[aria-modal="true"]')) return

    if (event.target.closest?.('textarea, [contenteditable="true"], input:not([type="radio"], [type="checkbox"], [type="button"], [type="submit"])')) return

    const command = event.ctrlKey || event.metaKey

    if (command && !event.altKey && letterOf(event) === 'z') {
        event.preventDefault()
        travel(event.shiftKey ? 'redo' : 'undo')
    } else if (event.key === 'Enter' && !command && !event.target.closest?.('button, a, summary, select, input') && stage.value?.write()) {
        event.preventDefault()
    } else {
        workspace.value.press(event)
    }
}

function discard() {
    asking.value = false
    send('discard')
}

onMounted(() => {
    window.addEventListener('keydown', pressed)
})

onBeforeUnmount(() => {
    window.removeEventListener('keydown', pressed)
})

const banner = 'mb-3 rounded-md border px-4 py-2 text-sm font-medium'
</script>

<template>
    <Head :title="t('builder.title', { title })" />

    <nav class="mb-3 text-sm" aria-label="Breadcrumb">
        <ol class="flex flex-wrap items-center gap-1.5">
            <li><Link :href="route(`${routeName}.index`)" class="text-muted hover:text-accent">{{ adminLabel }}</Link></li>
            <li class="text-muted" aria-hidden="true">›</li>
            <li><Link :href="urls.edit" class="text-muted hover:text-accent" dusk="builder-back">{{ title }}</Link></li>
        </ol>
    </nav>

    <!-- The buttons have a row of their own: the words about the draft change length as it saves, and must not move the page under the pointer. -->
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-bold text-fg">{{ t('builder.title', { title }) }}</h1>
        <p class="rounded-md border border-field bg-surface px-3 py-1 text-sm text-fg" role="status" dusk="builder-status" :data-status="status.key">
            <span aria-hidden="true">{{ status.sign }}</span> {{ status.text }}
        </p>
        <AdminButton v-if="unkept" variant="secondary" size="sm" :disabled="busy !== null" dusk="builder-retry" @click="keep()">{{ t('builder.retry') }}</AdminButton>
        <!-- The chosen view has a tick and a thick border, so colour is not the only sign. -->
        <div v-if="urls.preview" class="flex items-center gap-1 rounded-md bg-surface p-0.5 ring-1 ring-field" role="group" :aria-label="t('builder.view.label')">
            <button
                v-for="(drawing, key) in VIEWS"
                :key="key"
                type="button"
                class="inline-flex items-center gap-1.5 rounded-md border-2 px-3 py-1 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-focus max-lg:min-h-11"
                :class="view === key ? 'border-accent bg-accent-soft text-accent-soft-fg' : 'border-transparent text-fg hover:bg-hover'"
                :aria-pressed="view === key ? 'true' : 'false'"
                :dusk="`builder-view-${key}`"
                @click="choose(key)"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path :d="drawing" /></svg>
                {{ t(`builder.view.${key}`) }}
                <span v-if="view === key" aria-hidden="true">✓</span>
            </button>
        </div>
        <div class="flex w-full flex-wrap justify-end gap-2 max-lg:[&>*]:min-h-11">
            <AdminButton variant="secondary" class="max-sm:hidden" :href="urls.edit">{{ t('builder.back') }}</AdminButton>
            <AdminButton variant="secondary" :disabled="busy !== null || !past.canUndo.value" :title="`${COMMAND} Z`" dusk="builder-undo" @click="travel('undo')"><span aria-hidden="true">↶</span> {{ t('builder.undo') }}</AdminButton>
            <AdminButton variant="secondary" :disabled="busy !== null || !past.canRedo.value" :title="`${COMMAND} Shift Z`" dusk="builder-redo" @click="travel('redo')"><span aria-hidden="true">↷</span> {{ t('builder.redo') }}</AdminButton>
            <AdminButton variant="secondary" class="max-sm:hidden" dusk="builder-keys" @click="keys = true"><span aria-hidden="true">⌨</span> {{ t('builder.keys.button') }}</AdminButton>
            <AdminButton v-if="versions.length" variant="secondary" :disabled="busy !== null" dusk="builder-versions" @click="listing = true">{{ t('builder.versions.button') }}</AdminButton>
            <AdminButton v-if="dirty || draft" variant="secondary" :disabled="busy !== null" dusk="builder-discard" @click="asking = true">{{ t('builder.discard.button') }}</AdminButton>
            <AdminButton :disabled="busy !== null || !publishable" :loading="busy === 'publish'" dusk="builder-publish" @click="send('publish')">{{ t('builder.publish') }}</AdminButton>
        </div>
    </div>

    <p v-if="draft?.stale" :class="[banner, 'border-warning-soft-fg bg-warning-soft text-warning-soft-fg']" dusk="builder-stale">⚠ {{ t('builder.stale') }}</p>
    <p v-if="hidden" :class="[banner, 'border-field bg-surface-alt text-fg']" dusk="builder-hidden">ⓘ {{ t('builder.hidden') }}</p>
    <p v-if="notice" :class="[banner, 'border-success bg-success-soft text-success-soft-fg']" role="status" dusk="builder-notice">✓ {{ notice }}</p>
    <p v-if="problem" :class="[banner, 'border-2 border-danger bg-danger-soft text-danger-soft-fg']" role="alert" dusk="builder-problem">⚠ {{ problem }}</p>

    <ContentLocaleSwitcher v-if="showSwitcher" v-model="locale" :locales="locales" :fields="[field]" />

    <!-- Nothing is changed while the server is putting another tree here. -->
    <div :inert="busy === 'publish' || busy === 'discard' || busy === 'version'">
        <Workspace
            ref="workspace"
            v-model="tree"
            v-model:selected="selected"
            :types="field.types"
            :section-fields="field.sectionFields"
            :column-fields="field.columnFields"
            :block-fields="field.blockFields"
            :screen-fields="field.screenFields"
            :max-sections="field.maxSections"
            :max-columns="field.maxColumns"
            :max-blocks="field.maxBlocks"
            :version="field.version"
            :templates="field.landingTemplates"
            :library="field.sectionLibrary"
            :failed="failed"
            :problem="problem"
            :drawn="drawn"
            :view="view"
        >
            <template v-if="urls.preview" #preview="{ nameOf, screen, canvas, disabled, set, types, maxBlocks, full, add, drop, move, step }">
                <Preview
                    ref="stage"
                    :url="urls.preview"
                    :tree="tree"
                    :language="locale"
                    :selected="selected"
                    :screen="screen"
                    :name-of="(id) => nameOf(tree, id)"
                    :canvas="canvas"
                    :editable="!disabled"
                    :types="types"
                    :max-blocks="maxBlocks"
                    :full="full"
                    :pending="pending"
                    :publishing="publishing"
                    @open="layer = $event"
                    @publish="publishOpened"
                    @select="selected = $event"
                    @drawn="drawn = $event"
                    @edit="set"
                    @add="add"
                    @drop="drop"
                    @move="move"
                    @step="step"
                    @key="pressed"
                />
            </template>
        </Workspace>
    </div>

    <FormLayer
        v-if="layer"
        :url="layer.url"
        :page="layer.page"
        @close="closeLayer"
        @published="stage?.redraw()"
        @pending="pending = { ...pending, [layer.url]: $event }"
    />

    <AdminModal :show="asking" :title="t('builder.discard.title')" @close="asking = false">
        <p class="text-fg">{{ t('builder.discard.question') }}</p>
        <template #footer>
            <AdminButton variant="secondary" @click="asking = false">{{ t('common.cancel') }}</AdminButton>
            <AdminButton variant="danger" dusk="builder-discard-confirm" @click="discard">{{ t('builder.discard.button') }}</AdminButton>
        </template>
    </AdminModal>

    <AdminModal :show="conflict !== null" :title="t('builder.conflict.title')" @close="conflict = null">
        <p class="text-fg" dusk="builder-conflict">{{ conflict?.message }}</p>
        <p class="mt-2 text-sm text-muted">{{ t('builder.conflict.hint') }}</p>
        <template #footer>
            <AdminButton variant="secondary" dusk="builder-conflict-reload" @click="reload">{{ t('builder.conflict.reload') }}</AdminButton>
            <AdminButton variant="danger" dusk="builder-conflict-force" @click="send(conflict.step, true)">{{ t('builder.conflict.force') }}</AdminButton>
        </template>
    </AdminModal>

    <AdminModal :show="keys" :title="t('builder.keys.title')" max-width="lg" @close="keys = false">
        <p class="text-sm text-muted">{{ t('builder.keys.hint') }}</p>
        <dl class="mt-3 divide-y divide-line" dusk="builder-key-list">
            <div v-for="[name, pressedKeys] in KEYS" :key="name" class="flex items-center justify-between gap-4 py-2 text-sm">
                <dt class="text-fg">{{ t(`builder.${name}`) }}</dt>
                <dd><kbd class="whitespace-nowrap rounded border border-field bg-surface-alt px-2 py-0.5 font-sans text-fg">{{ pressedKeys }}</kbd></dd>
            </div>
        </dl>
    </AdminModal>

    <AdminModal :show="listing" :title="t('builder.versions.title')" max-width="lg" @close="listing = false">
        <p class="text-sm text-muted">{{ t('builder.versions.hint') }}</p>
        <p v-if="dirty" class="mt-2 text-sm font-medium text-fg">⚠ {{ t('builder.versions.replaces') }}</p>
        <ul class="mt-3 max-h-96 divide-y divide-line overflow-y-auto">
            <li v-for="(version, index) in versions" :key="version.id" class="flex items-center justify-between gap-3 py-2" :dusk="`builder-version-${index}`">
                <div class="min-w-0 text-sm text-fg">
                    <p class="font-medium">
                        {{ version.at ? date(version.at) : t('history.versions.baseline') }}
                        <span v-if="version.current" class="ml-1 rounded border border-field px-1.5 text-xs">{{ t('builder.versions.current') }}</span>
                    </p>
                    <p v-if="version.at" class="text-muted">
                        {{ version.admin || t('history.system') }}<template v-if="version.source"> · {{ t(`history.sources.${version.source}`) }}</template>
                    </p>
                </div>
                <AdminButton variant="secondary" size="sm" :dusk="`builder-open-version-${index}`" @click="openVersion(version)">{{ t('builder.versions.open') }}</AdminButton>
            </li>
        </ul>
    </AdminModal>
</template>
