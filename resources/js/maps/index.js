/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/*
 * One interface over the three providers, for the panel's field and the
 * site's maps. A provider's code (Leaflet, or the loader of the Yandex or
 * Google script) is fetched when a map of it is first drawn.
 *
 * createMap(element, config, view): `config` is what
 * Atrium\Admin\Maps\Maps::browser() gives, `view` is {center, zoom,
 * scrollWheelZoom, onError}. Places are [latitude, longitude] throughout.
 * It resolves to a map with:
 *
 *   setView(center, zoom?)        contains(place)      fit(places)
 *   setMarkers([{position, title, content?, onDrag?}])
 *   setAreas([[place, …], …])     setHandles([place, …], onDrag(index, place))
 *   onClick(handler(place))       search(text) → [{position, label}]
 *   resize()                      destroy()
 */

const DRIVERS = {
    osm: () => import('./leaflet'),
    yandex: () => import('./yandex'),
    google: () => import('./google'),
};

export async function createMap(element, config, view) {
    const driver = await (DRIVERS[config.provider] ?? DRIVERS.osm)();

    return driver.default(element, config, view);
}
