/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { ajaxHeaders } from './csrf'

/*
 * The form editor's screen asked for without leaving the page it is asked
 * from: the same address, answered as Inertia answers a visit, so the props
 * the editor opens with are the ones its own screen would have.
 */
const PROPS = 'title,adminLabel,routeName,field,tree,published,base,draft,versions,hidden,urls'

/**
 * The props of the form editor at $url, or null when it cannot be opened
 * (signed out, no right, the server's answer is not the editor). $version is
 * that of the page asking, `usePage().version`.
 */
export async function loadFormEditor(url, version) {
    try {
        const response = await fetch(url, {
            headers: ajaxHeaders({
                'X-Inertia': 'true',
                'X-Inertia-Version': version ?? '',
                'X-Inertia-Partial-Component': 'Admin/Builder/FormEditor',
                'X-Inertia-Partial-Data': PROPS,
            }),
        })

        if (!response.ok) return null

        const page = await response.json()

        return page.component === 'Admin/Builder/FormEditor' ? page.props : null
    } catch {
        return null
    }
}

/** Publishes the draft of the form at $url as its editor's own button does; whether the site has it now. */
export async function publishFormDraft(url, version) {
    const editor = await loadFormEditor(url, version)

    if (!editor) return false

    try {
        const response = await fetch(editor.urls.publish, {
            method: 'POST',
            headers: ajaxHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ draft: editor.draft?.id ?? null, force: false, tree: editor.tree, base: editor.base }),
        })

        return response.ok
    } catch {
        return false
    }
}
