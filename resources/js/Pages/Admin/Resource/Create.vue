<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { useForm, Link, Head } from '@inertiajs/vue3'
import { ref, computed, provide, nextTick } from 'vue'
import AdminCard from '../../../Components/Admin/UI/AdminCard.vue'
import AdminTabs from '../../../Components/Admin/Tabs/AdminTabs.vue'
import AdminTabPanel from '../../../Components/Admin/Tabs/AdminTabPanel.vue'
import FormField from '../../../Components/Admin/Fields/FormField.vue'
import ContentLocaleSwitcher from '../../../Components/Admin/Fields/ContentLocaleSwitcher.vue'
import SaveBar from '../../../Components/Admin/Form/SaveBar.vue'
import ErrorSummary from '../../../Components/Admin/Form/ErrorSummary.vue'
import { useContentLocale, initialValue, fieldHasError } from '../../../Support/contentLocale'
import { onlyChanged } from '../../../Support/ownValues'
import { useFormGuard, fieldErrors, focusField } from '../../../Support/recordForm'

const props = defineProps({
    routeName: String,
    createLabel: String,
    fields: Array,
    fieldsByTab: Object,
    tabs: Array,
    useTabs: Boolean,
    title: String,
    adminLabel: String,
})

// Active tab
const activeTab = ref(props.tabs?.[0]?.name || 'main')

// Initialize form data
const initialData = {}
if (props.useTabs && props.fieldsByTab) {
    Object.values(props.fieldsByTab).flat().forEach(field => {
        initialData[field.name] = initialValue(field, undefined)
    })
} else {
    props.fields.forEach(field => {
        initialData[field.name] = initialValue(field, undefined)
    })
}

const form = useForm(initialData)

const allFields = () => (props.useTabs && props.fieldsByTab ? Object.values(props.fieldsByTab).flat() : props.fields) || []
const { locale: contentLocale, locales: contentLocales, showSwitcher } = useContentLocale(allFields)

// Provide form data for child components (SlugField needs the source value)
const formData = computed(() => ({ ...form.data() }))
provide('formData', formData)
// The module key the AI buttons send (alveby/atrium-ai).
provide('aiModule', props.routeName?.replace(/^admin\./, '') || null)

// Use form.submit(method, url) rather than form.post()/form.put(): a field
// named e.g. "post" shadows the like-named method on the form object and the
// submit would fail with "form.post is not a function".
const changedOnly = onlyChanged(allFields(), initialData)
const submit = () => {
    if (changedOnly) form.transform(changedOnly)
    form.submit('post', route(`${props.routeName}.store`))
}

useFormGuard(form, submit)

// What stopped the last save, field by field.
const errors = computed(() => fieldErrors(form.errors, allFields()))

// A link of the summary: the field's tab, the language of the error, the cursor.
const goToField = ({ field, key }) => {
    const tab = Object.entries(props.fieldsByTab || {}).find(([, fields]) => fields.some(each => each.name === field.name))
    const language = key.slice(field.name.length + 1)

    if (tab) activeTab.value = tab[0]
    if (field.translatable && contentLocales.value.some(each => each.code === language)) contentLocale.value = language

    nextTick(() => focusField(field.name))
}

// Check for errors in tab
const hasTabErrors = (tabName) => {
    if (!props.fieldsByTab?.[tabName]) return false
    return props.fieldsByTab[tabName].some(field => fieldHasError(form.errors, field))
}

// Get error count for tab
const getTabErrorCount = (tabName) => {
    if (!props.fieldsByTab?.[tabName]) return 0
    return props.fieldsByTab[tabName].filter(field => fieldHasError(form.errors, field)).length
}

// Tabs with error badges
const tabsWithBadges = computed(() => {
    if (!props.tabs) return []
    return props.tabs.map(tab => ({
        ...tab,
        badge: getTabErrorCount(tab.name) > 0 ? String(getTabErrorCount(tab.name)) : null
    }))
})
</script>

<template>
    <Head :title="title" />
    <!-- Breadcrumb -->
    <div class="mb-6">
        <nav class="flex" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-3">
                <li class="inline-flex items-center">
                    <Link :href="route(`${props.routeName}.index`)" class="text-muted hover:text-accent">
                        {{ adminLabel }}
                    </Link>
                </li>
                <li>
                    <div class="flex items-center">
                        <svg class="w-4 h-4 text-muted" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                        <span class="ml-1 text-muted">{{ $t('resource.form.breadcrumb_create') }}</span>
                    </div>
                </li>
            </ol>
        </nav>
    </div>

    <div class="max-w-4xl">
        <h1 class="text-2xl font-bold text-fg mb-6">{{ title }}</h1>

        <ErrorSummary v-if="errors.length" :errors="errors" @go="goToField" />

        <!-- novalidate: the server checks every field and the form lists what to fix, in the
             language of the panel; a browser bubble would stop the save before that. -->
        <form novalidate @submit.prevent="submit" data-admin-form="true" :data-resource="routeName" data-context="create">
        <AdminCard>
                <ContentLocaleSwitcher
                    v-if="showSwitcher"
                    v-model="contentLocale"
                    :locales="contentLocales"
                    :fields="allFields()"
                    :errors="form.errors"
                />

                <!-- With Tabs -->
                <template v-if="useTabs && tabs && fieldsByTab">
                    <AdminTabs :tabs="tabsWithBadges" v-model="activeTab">
                        <template #default="{ activeTab: currentTab }">
                            <AdminTabPanel
                                v-for="tab in tabs"
                                :key="tab.name"
                                :name="tab.name"
                                :activeTab="currentTab"
                            >
                                <div class="space-y-6">
                                    <FormField
                                        v-for="field in fieldsByTab[tab.name]"
                                        :key="field.name"
                                        :field="field"
                                        v-model="form[field.name]"
                                        :errors="form.errors"
                                    />

                                    <!-- Empty tab message -->
                                    <div
                                        v-if="!fieldsByTab[tab.name]?.length"
                                        class="text-center py-12 text-muted"
                                    >
                                        <p>{{ $t('resource.form.empty_tab') }}</p>
                                    </div>
                                </div>
                            </AdminTabPanel>
                        </template>
                    </AdminTabs>
                </template>

                <!-- Without Tabs (backward compatibility) -->
                <template v-else>
                    <div class="space-y-6">
                        <FormField
                            v-for="field in fields"
                            :key="field.name"
                            :field="field"
                            v-model="form[field.name]"
                            :errors="form.errors"
                        />
                    </div>
                </template>

        </AdminCard>

        <SaveBar
            :dirty="form.isDirty"
            :processing="form.processing"
            :error-count="errors.length"
            :save-label="$t('common.create')"
            :back-href="route(`${props.routeName}.index`)"
        />
        </form>
    </div>
</template>
