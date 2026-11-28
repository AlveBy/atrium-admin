/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/**
 * How the site will word a page for search results and shared links, worked
 * out in the browser from the form. It follows what the server does (the SEO
 * module's MetaResolver, HasAdminSeo without it): what the editor typed, else
 * the template, else the name and the page's own text.
 *
 * `preview` is the SeoPreviewField's prop, `data` the form's values.
 */
export function seoPreview(preview, data, language) {
    const fallback = preview.defaultLanguage;

    const read = (name, code = language) => {
        const value = data[name];

        if (value && typeof value === 'object' && !Array.isArray(value)) {
            return String(value[code] ?? '').trim();
        }

        return typeof value === 'string' || typeof value === 'number' ? String(value).trim() : '';
    };

    const variable = (name) => {
        if (name === 'site') return preview.siteName;
        if (name === 'excerpt') {
            return excerpt(read('preview_text') || read('detail_text') || read('description'), 200);
        }

        return excerpt(read(name), 300);
    };

    const render = (template) => {
        // A part in square brackets goes when a variable inside it is empty;
        // an empty variable outside them voids the whole template.
        let missing = false;
        const fill = (text, onMissing) => text.replace(/\{(\w+)\}/g, (match, name) => {
            const value = variable(name);
            if (!value) onMissing();

            return value;
        });
        const bracketed = String(template || '').replace(/\[([^[\]]*)\]/g, (match, group) => {
            let empty = false;
            const filled = fill(group, () => { empty = true; });

            return empty ? '' : filled;
        });
        const text = tidy(fill(bracketed, () => { missing = true; }));

        return missing ? '' : text;
    };

    const pattern = (field) => (preview.patterns
        ? preview.patterns[language]?.[field]
        : preview[`${field}Pattern`]) || '';

    // The SEO tab holds one text for all languages: with the SEO module it
    // serves the default one and records written in one language.
    const translated = data.name !== null && typeof data.name === 'object';
    const own = !preview.ownTextsInDefaultLanguageOnly || language === fallback || !translated;
    const typed = (name) => render(read(name));

    const title = (own && typed('seo_title'))
        || render(pattern('title'))
        || read('name')
        || typed('seo_title')
        || read('name', fallback);

    const text = preview.descriptionField
        ? read(preview.descriptionField) || read(preview.descriptionField, fallback)
        : '';
    const description = (own && typed('seo_description'))
        || render(pattern('description'))
        || typed('seo_description')
        || excerpt(text, 300);

    return {
        title,
        fullTitle: title ? title + (preview.titleSuffix || '') : '',
        description,
        url: address(preview, data, language, read),
        image: imageUrl(read('seo_og_image')) || preview.image || null,
    };
}

function address(preview, data, language, read) {
    const base = String(preview.baseUrl || '').replace(/\/+$/, '');
    const code = preview.codeField ? read(preview.codeField) : '';
    const parent = preview.parentField ? preview.parentPaths?.[data[preview.parentField]] : '';
    const prefix = language && language !== preview.defaultLanguage ? language : '';

    return [base, prefix, parent, code].filter(Boolean).join('/');
}

/** A stored path or a full address, as the browser can load it. */
function imageUrl(value) {
    if (!value) return '';
    if (/^(https?:)?\/\//i.test(value) || value.startsWith('/')) return value;

    return `/storage/${value}`;
}

/** Plain text of an HTML fragment, cut at a sentence or at a word. */
export function excerpt(html, limit) {
    const spaced = String(html || '').replace(/<(\/?(?:p|div|br|li|ul|ol|h[1-6]|tr|td|th|table|blockquote|section|article|hr)\b)/gi, ' <$1');
    // A parsed document runs no script and loads nothing.
    const text = (new DOMParser().parseFromString(spaced, 'text/html').body.textContent || '')
        .replace(/\s+/g, ' ')
        .trim();

    if (text.length <= limit) return text;

    const sentence = text.slice(0, limit).match(/(.*[.!?])\s/);

    if (sentence && sentence[1].length >= Math.floor(limit / 2)) return sentence[1];

    return shorten(text, limit);
}

/** A text longer than the limit, cut at a word and ended with "…". */
export function shorten(text, limit) {
    const characters = Array.from(text);

    if (characters.length <= limit) return text;

    const cut = characters.slice(0, limit - 1).join('');
    const word = characters[limit - 1] === ' ' ? cut : cut.replace(/\s+\S*$/, '');

    return `${word.trimEnd()}…`;
}

function tidy(text) {
    return text
        .replace(/\s+/g, ' ')
        .replace(/\s+([,.:;!?])/g, '$1')
        .replace(/([|—–·-])(\s*[|—–·-])+/g, '$1')
        .replace(/^[ \t|—–·\-,:;]+|[ \t|—–·\-,:;]+$/g, '');
}
