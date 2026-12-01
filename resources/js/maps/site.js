/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/*
 * The maps of <x-atrium::map> on the site. A provider's code and its tiles are
 * asked for only when a map comes near the screen.
 */

import { createMap } from './index';

function balloon(place) {
    if (!place.title && !place.address && !place.url) {
        return null;
    }

    const box = document.createElement('div');
    box.className = 'atrium-map-popup';

    if (place.title || place.url) {
        const title = document.createElement(place.url ? 'a' : 'strong');
        title.textContent = place.title || place.url;

        if (place.url) {
            title.href = place.url;
        }

        box.append(title);
    }

    if (place.address && place.address !== place.title) {
        const address = document.createElement('div');
        address.textContent = place.address;
        box.append(address);
    }

    return box;
}

function fail(root, error) {
    if (error) {
        console.error(error);
    }

    root.dataset.atriumMapState = 'failed';
    root.querySelector('[data-atrium-map-canvas]').hidden = true;
    root.querySelector('[data-atrium-map-error]').hidden = false;
}

async function draw(root) {
    try {
        const { map: config, zoom, places } = JSON.parse(root.dataset.atriumMap);
        const map = await createMap(root.querySelector('[data-atrium-map-canvas]'), config, {
            center: [places[0].lat, places[0].lng],
            zoom,
            // The page scrolls past the map instead of zooming it.
            scrollWheelZoom: false,
            onError: () => fail(root),
        });

        map.setMarkers(places.map((place) => ({
            position: [place.lat, place.lng],
            title: place.title || place.address,
            content: balloon(place),
        })));
        map.setAreas(places.map((place) => place.area));

        const all = places.flatMap((place) => [[place.lat, place.lng], ...place.area]);

        if (all.length > 1) {
            map.fit(all);
        }

        if (root.dataset.atriumMapState !== 'failed') {
            root.dataset.atriumMapState = 'ready';
        }
    } catch (error) {
        fail(root, error);
    }
}

const seen = new IntersectionObserver((entries) => {
    entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
        seen.unobserve(entry.target);
        draw(entry.target);
    });
}, { rootMargin: '200px' });

document.querySelectorAll('[data-atrium-map]').forEach((root) => {
    root.querySelector('[data-atrium-map-canvas]').hidden = false;
    seen.observe(root);
});
