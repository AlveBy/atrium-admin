/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/* Yandex Maps, JavaScript API 2.1. See index.js for the interface. */

import { bounds, COLOR, escapeHtml, loadScript, place, scriptAddress } from './common';

/* The languages the API is published in; any other gets English. */
const LANGUAGES = { ru: 'ru_RU', be: 'ru_RU', kk: 'ru_RU', uz: 'ru_RU', uk: 'uk_UA', tr: 'tr_TR' };

const load = (config) => loadScript(
    scriptAddress(config, { apikey: config.apiKey, lang: LANGUAGES[config.language.split('-')[0]] ?? 'en_US' }),
    (resolve, reject) => {
        if (window.ymaps) {
            window.ymaps.ready(() => resolve(window.ymaps), reject);
        } else {
            reject(new Error('The map script brought no Yandex Maps.'));
        }
    },
);

export default async function create(element, config, view) {
    const ymaps = await load(config);
    const map = new ymaps.Map(element, { center: view.center, zoom: view.zoom, controls: ['zoomControl'] }, { suppressMapOpenBlock: true });

    if (view.scrollWheelZoom === false) {
        map.behaviors.disable('scrollZoom');
    }

    const areas = new ymaps.GeoObjectCollection();
    const markers = new ymaps.GeoObjectCollection();
    const handles = new ymaps.GeoObjectCollection();
    [areas, markers, handles].forEach((collection) => map.geoObjects.add(collection));
    const at = (coordinates) => place(coordinates[0], coordinates[1]);
    const draggable = (placemark, onDrag) => placemark.events.add('dragend', () => onDrag(at(placemark.geometry.getCoordinates())));

    return {
        setView: (center, zoom) => map.setCenter(center, zoom ?? map.getZoom()),
        contains(position) {
            const [[south, west], [north, east]] = map.getBounds();

            return position[0] >= south && position[0] <= north && position[1] >= west && position[1] <= east;
        },
        async fit(places) {
            if (places.length === 1) {
                map.setCenter(places[0], view.zoom);

                return;
            }

            await map.setBounds(bounds(places), { checkZoomRange: true, zoomMargin: 32 });

            if (map.getZoom() > view.zoom) {
                map.setZoom(view.zoom);
            }
        },
        setMarkers(list) {
            markers.removeAll();

            list.forEach((item) => {
                // Yandex reads both as HTML.
                const placemark = new ymaps.Placemark(item.position, {
                    hintContent: escapeHtml(item.title),
                    balloonContent: item.content?.outerHTML,
                }, { preset: 'islands#blueDotIcon', draggable: Boolean(item.onDrag) });

                if (item.onDrag) {
                    draggable(placemark, item.onDrag);
                }

                markers.add(placemark);
            });
        },
        setAreas(list) {
            areas.removeAll();

            list.filter((corners) => corners.length > 1).forEach((corners) => {
                // Silent, so that a click reaches the map under it.
                areas.add(new ymaps.Polygon([corners], {}, {
                    strokeColor: COLOR, strokeWidth: 3, fillColor: `${COLOR}26`, interactivityModel: 'default#silent',
                }));
            });
        },
        setHandles(corners, onDrag) {
            handles.removeAll();

            corners.forEach((position, index) => {
                const handle = new ymaps.Placemark(position, {}, { preset: 'islands#blueCircleDotIcon', draggable: true });
                draggable(handle, (moved) => onDrag(index, moved));
                handles.add(handle);
            });
        },
        onClick(handler) {
            map.events.add('click', (event) => handler(at(event.get('coords'))));
        },
        async search(text) {
            const answer = await ymaps.geocode(text, { results: 5 });
            const found = [];
            answer.geoObjects.each((object) => found.push({
                position: at(object.geometry.getCoordinates()),
                label: object.getAddressLine(),
            }));

            return found;
        },
        resize: () => map.container.fitToViewport(),
        destroy: () => map.destroy(),
    };
}
