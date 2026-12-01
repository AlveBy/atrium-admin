/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/* Google Maps, Maps JavaScript API. See index.js for the interface. */

import { COLOR, loadScript, place, scriptAddress } from './common';

const CALLBACK = 'atriumGoogleMapsReady';

/* Google tells of a refused key through one global function, after the map. */
const refused = new Set();

function load(config) {
    window.gm_authFailure = () => refused.forEach((handler) => handler());

    return loadScript(
        scriptAddress(config, { key: config.apiKey, language: config.language, loading: 'async', callback: CALLBACK }),
        (resolve, reject) => {
            window[CALLBACK] = async () => {
                try {
                    for (const library of ['maps', 'marker', 'geocoding']) {
                        await window.google.maps.importLibrary(library);
                    }

                    resolve(window.google.maps);
                } catch (error) {
                    reject(error);
                }
            };
        },
        true,
    );
}

export default async function create(element, config, view) {
    if (view.onError) {
        refused.add(view.onError);
    }

    const maps = await load(config);
    const literal = ([lat, lng]) => ({ lat, lng });
    const at = (position) => place(position.lat(), position.lng());
    const map = new maps.Map(element, {
        center: literal(view.center),
        zoom: view.zoom,
        mapTypeControl: false,
        streetViewControl: false,
        scrollwheel: view.scrollWheelZoom ?? true,
    });
    const info = new maps.InfoWindow();
    const layers = { areas: [], markers: [], handles: [] };
    const replace = (layer, objects) => {
        layers[layer].forEach((object) => object.setMap(null));
        layers[layer] = objects;
    };
    const draggable = (marker, onDrag) => marker.addListener('dragend', (event) => onDrag(at(event.latLng)));

    return {
        setView(center, zoom) {
            map.setCenter(literal(center));

            if (zoom !== undefined) {
                map.setZoom(zoom);
            }
        },
        contains: (position) => map.getBounds()?.contains(literal(position)) ?? false,
        fit(places) {
            if (places.length === 1) {
                map.setCenter(literal(places[0]));
                map.setZoom(view.zoom);

                return;
            }

            const all = new maps.LatLngBounds();
            places.forEach((position) => all.extend(literal(position)));
            maps.event.addListenerOnce(map, 'idle', () => {
                if (map.getZoom() > view.zoom) {
                    map.setZoom(view.zoom);
                }
            });
            map.fitBounds(all, 32);
        },
        setMarkers(list) {
            replace('markers', list.map((item) => {
                const marker = new maps.Marker({ map, position: literal(item.position), title: item.title, draggable: Boolean(item.onDrag) });

                if (item.content) {
                    marker.addListener('click', () => {
                        info.setContent(item.content);
                        info.open({ map, anchor: marker });
                    });
                }

                if (item.onDrag) {
                    draggable(marker, item.onDrag);
                }

                return marker;
            }));
        },
        setAreas(list) {
            replace('areas', list.filter((corners) => corners.length > 1).map((corners) => new maps.Polygon({
                map, paths: corners.map(literal), strokeColor: COLOR, strokeWeight: 3, fillColor: COLOR, fillOpacity: 0.15, clickable: false,
            })));
        },
        setHandles(corners, onDrag) {
            replace('handles', corners.map((position, index) => {
                const handle = new maps.Marker({
                    map,
                    position: literal(position),
                    draggable: true,
                    zIndex: 1000,
                    icon: { path: maps.SymbolPath.CIRCLE, scale: 7, fillColor: '#fff', fillOpacity: 1, strokeColor: COLOR, strokeWeight: 3 },
                });
                draggable(handle, (moved) => onDrag(index, moved));

                return handle;
            }));
        },
        onClick(handler) {
            map.addListener('click', (event) => handler(at(event.latLng)));
        },
        async search(text) {
            try {
                const { results } = await new maps.Geocoder().geocode({ address: text });

                return results.slice(0, 5).map((found) => ({ position: at(found.geometry.location), label: found.formatted_address }));
            } catch (error) {
                if (error.code === 'ZERO_RESULTS') {
                    return [];
                }

                throw error;
            }
        },
        resize: () => {},
        destroy() {
            refused.delete(view.onError);
            element.replaceChildren();
        },
    };
}
