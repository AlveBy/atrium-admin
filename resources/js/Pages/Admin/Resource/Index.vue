<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, defineAsyncComponent, onBeforeUnmount, ref, watch } from 'vue'
import { router, Head, usePage } from '@inertiajs/vue3'
import AdminButton from '../../../Components/Admin/UI/AdminButton.vue'
import AdminDataTable from '../../../Components/Admin/Table/AdminDataTable.vue'
import AdminMenu from '../../../Components/Admin/UI/AdminMenu.vue'
import AdminModal from '../../../Components/Admin/UI/AdminModal.vue'
import HelpSummary from '../../../Components/Admin/UI/HelpSummary.vue'
import { recordActionHref, runRecordAction } from '../../../Support/recordActions'
import ViewSwitcher from '../../../Components/Admin/Views/ViewSwitcher.vue'
import { t, tc } from '../../../Support/i18n'

// Only a module with a board loads it, and with it the drag-and-drop library.
const KanbanBoard = defineAsyncComponent(() => import('../../../Components/Admin/Views/KanbanBoard.vue'))
const CalendarView = defineAsyncComponent(() => import('../../../Components/Admin/Views/CalendarView.vue'))

const props = defineProps({
    routeName: String,
    createLabel: String,
    // The table's page of records; the other looks have none.
    items: { type: Object, default: null },
    columns: Array,
    filters: Object,
    title: String,
    // view / create / update / delete — what the administrator's roles allow here.
    can: { type: Object, default: () => ({}) },
    // Buttons on a record: a filled create form, a link, a server action.
    actions: { type: Array, default: () => [] },
    // Where the link buttons of each row lead: id => name => address.
    actionUrls: { type: [Object, Array], default: () => ({}) },
    // Buttons over the checked rows ("Delete" and the module's own).
    bulkActions: { type: Array, default: () => [] },
    // import / export — whether the module has them and the roles allow them.
    transfer: { type: Object, default: () => ({}) },
    // Buttons above the list added by packages ("Fields" of custom fields).
    links: { type: Array, default: () => [] },
    // Filters drawn above the list, the module's and other modules': name, type, label, options.
    filterControls: { type: Array, default: () => [] },
    // The looks of the list the module declared ('table', 'kanban', 'calendar'…) and the one drawn now.
    views: { type: Array, default: () => [] },
    view: { type: String, default: 'table' },
    // The kanban board: columns with their first cards.
    board: { type: Object, default: null },
    // The calendar: the mode, the days it draws and the records on them.
    calendar: { type: Object, default: null },
    // Records that switch themselves on or off later: id => their times.
    scheduled: { type: [Object, Array], default: () => ({}) },
    // Days a deleted record waits in the trash, 0 until it is emptied by
    // hand, null when the module deletes for good.
    trashDays: { type: Number, default: null },
})

// Filters from the address (?module=…) that the module declared: kept on
// search and sort, and passed on to the create form.
const listFilters = computed(() => Object.fromEntries(
    Object.entries(props.filters || {}).filter(([key]) => !['search', 'sort', 'direction'].includes(key))
))

// What is chosen in each drawn filter, '' for any. A change reloads the
// list from its first page, keeping the search and the sort.
const chosen = ref(Object.fromEntries(props.filterControls.map((filter) => [filter.name, props.filters?.[filter.name] ?? ''])))
const activeFilters = computed(() => props.filterControls.filter((filter) => chosen.value[filter.name] !== '').length)

const applyFilters = () => {
    sent = search.value
    const query = { ...listFilters.value, search: search.value, sort: props.filters.sort, direction: props.filters.direction }

    for (const filter of props.filterControls) {
        if (chosen.value[filter.name] === '') {
            delete query[filter.name]
        } else {
            query[filter.name] = chosen.value[filter.name]
        }
    }

    router.get(route(`${props.routeName}.index`), { ...calendarQuery.value, ...query }, { preserveState: true, preserveScroll: true })
}

const resetFilters = () => {
    for (const filter of props.filterControls) {
        chosen.value[filter.name] = ''
    }

    applyFilters()
}

// A calendar keeps its mode and its day when the list is searched or filtered.
const calendarQuery = computed(() => (props.calendar ? { mode: props.calendar.mode, date: props.calendar.date } : {}))

// What a change of the look keeps: the search and the filters.
const switchQuery = computed(() => Object.fromEntries(
    Object.entries({ ...listFilters.value, search: search.value }).filter(([, value]) => value !== '' && value !== null)
))

// A list with nothing in it yet, not one that a search or a filter emptied:
// it says what will be here instead of "No data".
const isEmpty = computed(() => props.items?.total === 0 && !props.filters.search && Object.keys(listFilters.value).length === 0)

// One a search or a filter emptied: it says so, and how to get back.
const nothingFound = computed(() => props.items?.total === 0 && !isEmpty.value)

// What only some lists have goes under "More": the primary button stays
// the one that adds a record.
const hasMore = computed(() => props.links.length > 0 || props.transfer.import || props.transfer.export)

const editUrl = (item) => route(`${props.routeName}.edit`, item.id)

const rowActions = props.actions.map((action) => ({
    ...action,
    href: (item) => recordActionHref(props.routeName, action, item, props.actionUrls),
}))

const selected = ref([])
// After a search, a page turn or an action, rows that left the page leave
// the selection too: a bulk button acts only on what is in front of the eyes.
watch(() => props.items?.data, (rows) => {
    const ids = (rows || []).map((row) => row.id)
    selected.value = selected.value.filter((id) => ids.includes(id))
})

// A button that asks first: { action, run }.
const pending = ref(null)

const ask = (action, run) => {
    if (action.confirm) {
        pending.value = { action, run }
    } else {
        run()
    }
}

const confirmPending = () => {
    const { run } = pending.value
    pending.value = null
    run()
}

const handleRecordAction = ({ action, item }) => ask(action, () => runRecordAction(props.routeName, action, item))

const handleBulkAction = (action) => ask(action, () => {
    router.post(route(`${props.routeName}.bulk`, { action: action.name }), { ids: selected.value }, { preserveScroll: true })
})

const search = ref(props.filters.search || '')
const showDeleteModal = ref(false)
const itemToDelete = ref(null)

// The search the list was last asked for: a pause after "Reset" or after
// Enter does not ask for it again.
let sent = props.filters.search || ''

const handleSearch = () => {
    clearTimeout(typing)
    if (search.value === sent) return
    sent = search.value

    router.get(route(`${props.routeName}.index`), { ...calendarQuery.value, ...listFilters.value, search: search.value }, {
        preserveState: true,
        preserveScroll: true,
    })
}

// The list follows the field as it is typed in, once the typing pauses;
// Enter does not wait.
let typing = null
const SEARCH_PAUSE = 350
watch(search, () => {
    clearTimeout(typing)
    typing = setTimeout(handleSearch, SEARCH_PAUSE)
})
onBeforeUnmount(() => clearTimeout(typing))

const clearSearch = () => {
    search.value = ''
    handleSearch()
}

// Out of "Nothing found": no search and no filter, the module's own ones
// from the address (?module=…) kept.
const resetAll = () => {
    search.value = ''
    for (const filter of props.filterControls) {
        chosen.value[filter.name] = ''
    }
    applyFilters()
}

// The question before a delete names the record and says where it goes.
const deleteTitle = computed(() => {
    const item = itemToDelete.value
    const name = item ? titleOf(item) : ''

    return name ? t('resource.delete.title_named', { title: name }) : t('resource.delete.title')
})

const locale = () => (usePage().props.locale || 'en').replace('_', '-')
const period = () => new Intl.NumberFormat(locale(), { style: 'unit', unit: 'day', unitDisplay: 'long' }).format(props.trashDays)

const deleteText = computed(() => {
    if (props.trashDays === null) return t('resource.delete.for_good')

    return props.trashDays > 0 ? t('resource.delete.to_trash', { days: period() }) : t('resource.delete.to_trash_forever')
})

// The words a record goes by: the first text column after its number.
const titleOf = (item) => {
    const column = (props.columns || []).find((candidate) => !['image', 'boolean'].includes(candidate.type) && candidate.name !== 'id')
    const value = column ? item[column.name] : null

    return value === null || value === undefined || value === '' ? '' : String(value)
}

const handleSort = ({ column, direction }) => {
    router.get(route(`${props.routeName}.index`), {
        ...props.filters,
        sort: column,
        direction: direction,
    }, {
        preserveState: true,
        preserveScroll: true,
    })
}

// The export is what the list shows now: the same search, sort and filters, every page of it.
const exportAs = (format) => {
    const query = Object.fromEntries(Object.entries(props.filters || {}).filter(([, value]) => value !== '' && value !== null))

    window.location.assign(route(`${props.routeName}.export`, { ...query, format }))
}

const handleEdit = (item) => {
    router.visit(route(`${props.routeName}.edit`, item.id))
}

const confirmDelete = (item) => {
    itemToDelete.value = item
    showDeleteModal.value = true
}

const handleDelete = () => {
    if (itemToDelete.value) {
        router.delete(route(`${props.routeName}.destroy`, itemToDelete.value.id), {
            onSuccess: () => {
                showDeleteModal.value = false
                itemToDelete.value = null
            }
        })
    }
}
</script>

<template>
    <Head :title="title" />
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 :data-page-title="routeName" class="text-2xl font-bold text-fg">{{ title }}</h1>
            <HelpSummary />
            <p v-if="items" class="mt-1 text-sm text-muted">
                {{ $t('resource.index.total', { count: items.total }) }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <ViewSwitcher
                v-if="views.length > 1"
                :route-name="routeName"
                :views="views"
                :view="view"
                :query="switchQuery"
            />
            <AdminMenu
                v-if="hasMore"
                :label="$t('resource.index.more')"
                data-action="more"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-field bg-surface px-3 text-sm font-medium text-fg hover:bg-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-focus"
            >
                <template #button>
                    {{ $t('resource.index.more') }}
                    <svg class="h-4 w-4 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </template>
                <template #default="{ close }">
                    <a v-for="link in links" :key="link.name" role="menuitem" :data-link="link.name" :href="link.href" class="flex w-full items-center gap-2 px-3 py-2 text-left text-fg hover:bg-hover focus:bg-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-focus">
                        <svg class="h-4 w-4 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7" />
                        </svg>
                        {{ link.label }}
                    </a>
                    <a v-if="transfer.import" role="menuitem" data-action="import" :href="route(`${props.routeName}.import`)" class="flex w-full items-center gap-2 px-3 py-2 text-left text-fg hover:bg-hover focus:bg-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-focus">
                        <svg class="h-4 w-4 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        {{ $t('import.title') }}
                    </a>
                    <button v-if="transfer.export" type="button" role="menuitem" data-action="export-xlsx" class="flex w-full items-center gap-2 px-3 py-2 text-left text-fg hover:bg-hover focus:bg-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-focus" @click="close(); exportAs('xlsx')">
                        <svg class="h-4 w-4 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        {{ $t('export.title') }} {{ $t('export.xlsx') }}
                    </button>
                    <button v-if="transfer.export" type="button" role="menuitem" data-action="export-csv" class="flex w-full items-center gap-2 px-3 py-2 text-left text-fg hover:bg-hover focus:bg-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-focus" @click="close(); exportAs('csv')">
                        <svg class="h-4 w-4 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        {{ $t('export.title') }} {{ $t('export.csv') }}
                    </button>
                </template>
            </AdminMenu>
            <AdminButton v-if="can.create !== false" data-action="create" :href="route(`${props.routeName}.create`, listFilters)">
                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                {{ createLabel || $t('common.create') }}
            </AdminButton>
        </div>
    </div>

    <div class="mb-6">
        <!-- The list follows the field as it is typed in: no "Find" button. -->
        <div role="search" class="relative max-w-md">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
            </svg>
            <input
                v-model="search"
                type="search"
                :placeholder="$t('resource.index.search_placeholder')"
                :aria-label="$t('resource.index.search_placeholder')"
                data-search-input="true"
                class="h-9 w-full rounded-lg border border-field bg-surface pl-9 pr-9 text-sm text-fg placeholder:text-muted focus:border-focus focus:ring-focus [&::-webkit-search-cancel-button]:hidden"
                @keydown.enter.prevent="handleSearch"
                @keydown.esc="search && clearSearch()"
            />
            <button
                v-if="search"
                type="button"
                data-action="search-clear"
                :aria-label="$t('resource.index.search_clear')"
                :title="$t('resource.index.search_clear')"
                class="absolute right-1.5 top-1/2 inline-flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded text-muted hover:bg-hover hover:text-fg focus:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                @click="clearSearch"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!--
            Filters of the list. A chosen one shows its value in bold and
            the reset button counts them: not only a colour tells them.
        -->
        <div
            v-if="filterControls.length"
            role="group"
            :aria-label="$t('resource.filters.title')"
            data-filters="true"
            class="mt-3 flex flex-wrap items-end gap-3"
        >
            <div v-for="filter in filterControls" :key="filter.name" class="flex flex-col gap-1">
                <label :for="`filter-${filter.name}`" class="text-sm font-medium text-fg">{{ filter.label }}</label>
                <select
                    :id="`filter-${filter.name}`"
                    v-model="chosen[filter.name]"
                    :data-filter="filter.name"
                    :data-active="chosen[filter.name] !== '' || null"
                    class="rounded-lg border border-field bg-surface px-3 py-2 text-sm text-fg focus:border-focus focus:ring-focus"
                    :class="{ 'font-semibold': chosen[filter.name] !== '' }"
                    @change="applyFilters"
                >
                    <option value="">{{ $t('resource.filters.any') }}</option>
                    <option v-for="option in filter.options" :key="option.value" :value="option.value">{{ option.label }}</option>
                </select>
            </div>
            <button
                v-if="activeFilters"
                type="button"
                data-filters-reset="true"
                class="rounded px-2 py-2 text-sm text-fg underline hover:no-underline focus:outline-none focus:ring-2 focus:ring-focus"
                @click="resetFilters"
            >
                {{ $t('resource.filters.reset') }} ({{ activeFilters }})
            </button>
        </div>
    </div>

    <KanbanBoard
        v-if="view === 'kanban' && board"
        :route-name="routeName"
        :board="board"
        :filters="switchQuery"
        :can-move="can.update !== false"
    />
    <CalendarView
        v-if="view === 'calendar' && calendar"
        :route-name="routeName"
        :calendar="calendar"
        :filters="switchQuery"
        :create-query="listFilters"
        :can-move="can.update !== false"
        :can-create="can.create !== false"
    />

    <template v-if="items">
    <!--
        The bar above the list while rows are checked. The count is read
        out as it changes; "Delete" is told apart by its icon, not only
        by its colour.
    -->
    <p class="sr-only" aria-live="polite">{{ selected.length ? tc('actions.bulk.selected', selected.length) : '' }}</p>
    <div
        v-if="bulkActions.length && selected.length"
        role="region"
        :aria-label="$t('actions.bulk.region')"
        data-bulk-bar="true"
        class="mb-3 flex flex-wrap items-center gap-3 rounded-lg border border-accent bg-accent-soft px-4 py-2 text-accent-soft-fg"
    >
        <span data-bulk-count class="text-sm font-semibold">{{ tc('actions.bulk.selected', selected.length) }}</span>
        <AdminButton
            v-for="action in bulkActions"
            :key="action.name"
            :data-bulk-action="action.name"
            :variant="action.name === 'delete' ? 'danger' : 'secondary'"
            size="sm"
            @click="handleBulkAction(action)"
        >
            <svg v-if="action.name === 'delete'" class="mr-1.5 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
            {{ action.label }}
        </AdminButton>
        <button
            type="button"
            data-bulk-clear
            class="ml-auto rounded px-2 py-1 text-sm underline hover:no-underline focus:outline-none focus:ring-2 focus:ring-focus"
            @click="selected = []"
        >
            {{ $t('actions.bulk.clear') }}
        </button>
    </div>

    <div
        v-if="isEmpty"
        data-empty-hint
        class="rounded-lg border border-dashed border-field bg-surface px-6 py-10 text-center"
    >
        <p class="mx-auto max-w-xl text-fg">{{ $page.props.help?.empty || $t('resource.index.empty') }}</p>
        <AdminButton
            v-if="can.create !== false"
            data-action="create-first"
            class="mt-4"
            :href="route(`${props.routeName}.create`, listFilters)"
        >
            {{ $t('resource.index.create_first') }}
        </AdminButton>
    </div>

    <div
        v-else-if="nothingFound"
        data-nothing-found
        role="status"
        class="rounded-lg border border-dashed border-field bg-surface px-6 py-10 text-center"
    >
        <svg class="mx-auto h-8 w-8 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
        </svg>
        <p class="mt-3 font-semibold text-fg">{{ $t('resource.index.nothing_found') }}</p>
        <p class="mx-auto mt-1 max-w-md text-sm text-muted">
            {{ filters.search ? $t('resource.index.nothing_found_for', { search: filters.search }) : $t('resource.index.nothing_found_filters') }}
        </p>
        <AdminButton data-action="reset-search" variant="secondary" class="mt-4" @click="resetAll">
            {{ $t('resource.index.reset') }}
        </AdminButton>
    </div>

    <AdminDataTable
        v-else
        :columns="columns"
        :items="items"
        :sort-by="filters.sort"
        :sort-direction="filters.direction"
        :can-delete="can.delete !== false"
        :row-actions="rowActions"
        :scheduled="scheduled"
        :edit-url="editUrl"
        :selectable="bulkActions.length > 0"
        v-model:selected="selected"
        @action="handleRecordAction"
        @sort="handleSort"
        @edit="handleEdit"
        @delete="confirmDelete"
    />
    </template>

    <AdminModal
        :show="showDeleteModal"
        :title="deleteTitle"
        @close="showDeleteModal = false"
    >
        <p data-delete-text class="text-muted">
            {{ deleteText }}
        </p>

        <template #footer>
            <AdminButton data-action="delete-cancel" variant="secondary" @click="showDeleteModal = false">
                {{ $t('common.cancel') }}
            </AdminButton>
            <AdminButton data-action="delete-confirm" variant="danger" @click="handleDelete">
                {{ $t('common.delete') }}
            </AdminButton>
        </template>
    </AdminModal>

    <AdminModal
        :show="pending !== null"
        :title="$t('actions.confirm_title')"
        @close="pending = null"
    >
        <p data-action-question class="text-fg">{{ pending?.action.confirm }}</p>

        <template #footer>
            <AdminButton data-action="action-cancel" variant="secondary" @click="pending = null">
                {{ $t('common.cancel') }}
            </AdminButton>
            <AdminButton
                data-action="action-confirm"
                :variant="pending?.action.name === 'delete' ? 'danger' : 'primary'"
                @click="confirmPending"
            >
                {{ pending?.action.label }}
            </AdminButton>
        </template>
    </AdminModal>
</template>
