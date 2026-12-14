/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/**
 * Changes to the tree of a page built of blocks (docs/site-builder.md).
 *
 * A stored tree is never rewritten to suit the editor: what is not touched
 * stays as it came, absent keys absent and empty settings as the server sent
 * them. Every change returns a new tree; the one given is left alone.
 */
export const GRID = 12;

/** The screen widths, widest first: a narrower one follows the wider unless it has its own. */
export const SCREENS = ['desktop', 'tablet', 'phone'];

/** What a node has when no screen says otherwise. */
const DEFAULTS = { visibility: 'shown', padding: 'medium', gap: 'medium' };

const isObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value);

/** An empty PHP array arrives as [] where the tree means an empty object. */
export const object = (value) => (isObject(value) ? value : {});
export const list = (value) => (Array.isArray(value) ? value : []);

export const sectionsOf = (tree) => list(tree?.sections);
export const columnsOf = (section) => list(section?.columns);
export const blocksOf = (column) => list(column?.blocks);

const clone = (value) => JSON.parse(JSON.stringify(value));

let lastId = 0;

/** Unique in the tree: the time, a counter and chance. */
export function newId(prefix) {
    return `${prefix}${Date.now().toString(36)}${++lastId}${Math.random().toString(36).slice(2, 6)}`;
}

/**
 * Where a node is: its kind, the indexes down to it and the nodes on the way.
 * Null when the tree has no node with this id.
 */
export function locate(tree, id) {
    const sections = sectionsOf(tree);

    for (let s = 0; s < sections.length; s++) {
        const section = sections[s];

        if (section.id === id) {
            return { kind: 'section', s, section, node: section };
        }

        const columns = columnsOf(section);

        for (let c = 0; c < columns.length; c++) {
            const column = columns[c];

            if (column.id === id) {
                return { kind: 'column', s, c, section, column, node: column };
            }

            const blocks = blocksOf(column);

            for (let b = 0; b < blocks.length; b++) {
                if (blocks[b].id === id) {
                    return { kind: 'block', s, c, b, section, column, node: blocks[b] };
                }
            }
        }
    }

    return null;
}

/** A new tree: `mutate` gets a copy of the sections. */
function changed(tree, version, mutate) {
    const next = { ...(isObject(tree) ? clone(tree) : {}), version };
    next.sections = list(next.sections);
    mutate(next);

    return next;
}

/** The list a node sits in, in a tree that may be changed. */
function siblings(tree, found) {
    if (found.kind === 'section') {
        return [tree.sections, found.s];
    }

    const section = tree.sections[found.s];

    return found.kind === 'column'
        ? [section.columns, found.c]
        : [section.columns[found.c].blocks, found.b];
}

/** Columns of a row take equal parts of the twelve. */
function share(columns) {
    for (const column of columns) {
        column.settings = { ...object(column.settings), span: Math.floor(GRID / columns.length) };
    }
}

export function addSection(tree, version, section) {
    return changed(tree, version, (next) => next.sections.push(section));
}

/** The rows a section can be made into: what each of its columns takes of the twelve. */
export const ROWS = { one: [12], two: [6, 6], three: [4, 4, 4], wide: [8, 4], narrow: [4, 8] };

/** The blocks of the columns a row of `count` has no place for, and of the last one it keeps. */
export function merged(section, count) {
    return columnsOf(section).slice(count - 1).flatMap(blocksOf);
}

/**
 * Makes a section a row of these spans. Its columns stay as they are, further
 * ones come from `column`, and the blocks of those taken away go to the last
 * that stays.
 */
export function setRow(tree, version, sectionId, spans, column) {
    const found = locate(tree, sectionId);

    return changed(tree, version, (next) => {
        const section = next.sections[found.s];
        const kept = list(section.columns).slice(0, spans.length);

        if (columnsOf(section).length > spans.length) {
            kept[spans.length - 1].blocks = merged(section, spans.length);
        }

        while (kept.length < spans.length) {
            kept.push(column());
        }

        kept.forEach((one, at) => { one.settings = { ...object(one.settings), span: spans[at] }; });
        section.columns = kept;
    });
}

/** A node and all it holds, under ids of their own. */
function renamed(node, kind) {
    const copy = { ...node, id: newId(kind[0]) };

    if (kind === 'section') {
        copy.columns = columnsOf(node).map((column) => renamed(column, 'column'));
    }

    if (kind === 'column') {
        copy.blocks = blocksOf(node).map((block) => renamed(block, 'block'));
    }

    return copy;
}

/** Puts a copy of a node right after it: the new tree and the id of the copy. */
export function duplicate(tree, version, id) {
    const found = locate(tree, id);
    let made = null;

    const next = changed(tree, version, (copy) => {
        const [items, index] = siblings(copy, found);
        const node = renamed(items[index], found.kind);
        made = node.id;
        items.splice(index + 1, 0, node);
    });

    return { tree: next, id: made };
}

/** Puts sections into the page one after another, the first at `index`. */
export function insertSections(tree, version, sections, index) {
    return changed(tree, version, (next) => next.sections.splice(index, 0, ...sections));
}

export function addColumn(tree, version, sectionId, column) {
    const found = locate(tree, sectionId);

    return changed(tree, version, (next) => {
        const section = next.sections[found.s];
        section.columns = [...list(section.columns), column];
        share(section.columns);
    });
}

/** Puts a new block into a column at `index`; at the end without one. */
export function addBlock(tree, version, columnId, block, index = null) {
    const found = locate(tree, columnId);

    return changed(tree, version, (next) => {
        const column = next.sections[found.s].columns[found.c];
        column.blocks = list(column.blocks);
        column.blocks.splice(index ?? column.blocks.length, 0, block);
    });
}

/**
 * Takes a block out of its column and puts it into `columnId` at `index`,
 * counted without the block itself; at the end without one.
 */
export function moveBlock(tree, version, blockId, columnId, index = null) {
    const from = locate(tree, blockId);
    const to = locate(tree, columnId);

    return changed(tree, version, (next) => {
        const [block] = next.sections[from.s].columns[from.c].blocks.splice(from.b, 1);
        const column = next.sections[to.s].columns[to.c];
        column.blocks = list(column.blocks);
        column.blocks.splice(index ?? column.blocks.length, 0, block);
    });
}

/** One place up (-1) or down (1) among its siblings. */
export function step(tree, version, id, by) {
    const found = locate(tree, id);

    return changed(tree, version, (next) => {
        const [items, index] = siblings(next, found);
        items.splice(index + by, 0, ...items.splice(index, 1));
    });
}

export function remove(tree, version, id) {
    const found = locate(tree, id);

    return changed(tree, version, (next) => {
        const [items, index] = siblings(next, found);
        items.splice(index, 1);

        if (found.kind === 'column') {
            share(items);
        }
    });
}

export function setSetting(tree, version, id, name, value) {
    const found = locate(tree, id);

    return changed(tree, version, (next) => {
        const [items, index] = siblings(next, found);
        items[index].settings = { ...object(items[index].settings), [name]: value };
    });
}

/**
 * Chooses what the further settings of a block depend on (a block type's
 * `variantBy`). Those of the choice before go with it; the `shared` ones,
 * which every choice has, stay. Choosing the same again changes nothing.
 */
export function setVariant(tree, version, id, name, value, shared) {
    const found = locate(tree, id);

    return changed(tree, version, (next) => {
        const [items, index] = siblings(next, found);
        const settings = object(items[index].settings);
        // Nothing stored and the empty choice are one and the same.
        const kept = (settings[name] ?? '') === (value ?? '')
            ? settings
            : Object.fromEntries(Object.entries(settings).filter(([key]) => shared.includes(key)));
        items[index].settings = { ...kept, [name]: value };
    });
}

/**
 * What a node has on a screen: set there, or on a wider screen. The width of
 * a column is its own `span` on a desktop, and on a phone it is the whole row
 * until the phone has one. Null for a place nobody asked for.
 */
export function valueOn(node, screen, name) {
    const own = (at) => object(object(node.screens)[at])[name];

    if (name === 'span') {
        const wide = object(node.settings).span ?? GRID;

        return screen === 'desktop' ? wide : own(screen) ?? (screen === 'phone' ? GRID : wide);
    }

    return SCREENS.slice(0, SCREENS.indexOf(screen) + 1)
        .reduce((value, at) => own(at) ?? value, DEFAULTS[name] ?? null);
}

/** What a node would have on a screen that set nothing itself. */
export function inheritedOn(node, screen, name) {
    return valueOn({ ...node, screens: { ...object(node.screens), [screen]: {} } }, screen, name);
}

/**
 * Sets what a node has on one screen. An empty value takes the setting away,
 * and with the last one the screen and `screens`: the node is as it was.
 */
export function setScreenSetting(tree, version, id, screen, name, value) {
    const found = locate(tree, id);

    return changed(tree, version, (next) => {
        const [items, index] = siblings(next, found);
        const node = items[index];
        const settings = { ...object(object(node.screens)[screen]), [name]: value };
        const screens = { ...object(node.screens), [screen]: settings };

        if (value === '' || value === null) {
            delete settings[name];
        }

        if (!Object.keys(settings).length) {
            delete screens[screen];
        }

        if (Object.keys(screens).length) {
            node.screens = screens;
        } else {
            delete node.screens;
        }
    });
}

/**
 * Where a block added without pointing goes: after the selected block, at the
 * end of the selected column or of the selected section's last column, and
 * otherwise at the end of the page. Null when there is no column for it.
 */
export function target(tree, selected) {
    const found = selected ? locate(tree, selected) : null;

    if (found?.kind === 'block') {
        return { columnId: found.column.id, index: found.b + 1 };
    }

    if (found?.kind === 'column') {
        return { columnId: found.column.id, index: blocksOf(found.column).length };
    }

    const sections = sectionsOf(tree);
    const column = columnsOf(found?.section ?? sections[sections.length - 1]).at(-1);

    return column ? { columnId: column.id, index: blocksOf(column).length } : null;
}

/** Whether there is room for a copy beside a section or a block; a column is not copied. */
export function roomForCopy(tree, id, maxSections, maxBlocks) {
    const found = locate(tree, id);

    if (found?.kind === 'section') {
        return sectionsOf(tree).length < maxSections;
    }

    return found?.kind === 'block' && blocksOf(found.column).length < maxBlocks;
}

/** Every node of the tree, outer ones before what they hold. */
const nodesOf = (tree) => sectionsOf(tree).flatMap((section) => [
    section,
    ...columnsOf(section).flatMap((column) => [column, ...blocksOf(column)]),
]);

/**
 * What was typed between two trees: "node:setting" when they differ in the
 * words of that one setting of one node, and null otherwise.
 */
export function typed(before, after) {
    const [one, other] = [nodesOf(before), nodesOf(after)];
    const changes = [];

    if (one.length !== other.length) {
        return null;
    }

    for (const [at, node] of other.entries()) {
        if (node.id !== one[at].id) {
            return null;
        }

        const [was, is] = [object(one[at].settings), object(node.settings)];

        for (const name of new Set([...Object.keys(was), ...Object.keys(is)])) {
            if (written(was[name]) !== written(is[name])) {
                changes.push({ run: `${node.id}:${name}`, value: is[name] });
            }
        }
    }

    const words = changes.length === 1 ? (isObject(changes[0].value) ? Object.values(changes[0].value) : [changes[0].value]) : [];

    return words.length && words.every((word) => typeof word === 'string') ? changes[0].run : null;
}

/** The same content: key order aside, an empty list and an empty object alike. */
function written(value) {
    if (Array.isArray(value)) {
        return value.length ? `[${value.map(written).join(',')}]` : '{}';
    }

    if (isObject(value)) {
        return `{${Object.keys(value).sort().map((key) => `${JSON.stringify(key)}:${written(value[key])}`).join(',')}}`;
    }

    return JSON.stringify(value ?? null);
}

/** Whether two trees draw the same page. A page without sections is empty, however it is written. */
export function same(one, other) {
    const print = (tree) => (sectionsOf(tree).length ? written(tree) : '');

    return print(one) === print(other);
}
