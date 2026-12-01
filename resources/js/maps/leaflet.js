/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/* OpenStreetMap drawn by Leaflet: no key. See index.js for the interface. */

import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { COLOR, place } from './common';

const PIN = `<svg width="30" height="40" viewBox="0 0 30 40" aria-hidden="true"><path fill="${COLOR}" stroke="#fff" stroke-width="2" d="M15 1C7.3 1 1 7.2 1 14.9 1 25.3 15 39 15 39s14-13.7 14-24.1C29 7.2 22.7 1 15 1Z"/><circle cx="15" cy="15" r="5" fill="#fff"/></svg>`;

const pin = () => L.divIcon({ className: 'atrium-map-pin', html: PIN, iconSize: [30, 40], iconAnchor: [15, 39], popupAnchor: [0, -34] });

const corner = () => L.divIcon({
    className: 'atrium-map-corner',
    html: `<span style="display:block;width:16px;height:16px;box-sizing:border-box;border:3px solid ${COLOR};background:#fff"></span>`,
    iconSize: [16, 16],
});

export default function create(element, config, view) {
    const map = L.map(element, { center: view.center, zoom: view.zoom, scrollWheelZoom: view.scrollWheelZoom ?? true });
    L.tileLayer(config.tiles, { maxZoom: 19, attribution: config.attribution }).addTo(map);

    const areas = L.layerGroup().addTo(map);
    const markers = L.layerGroup().addTo(map);
    const handles = L.layerGroup().addTo(map);
    // Panned around the world, the same place comes with another longitude.
    const at = (position) => {
        const wrapped = position.wrap();

        return place(wrapped.lat, wrapped.lng);
    };

    return {
        setView: (center, zoom) => map.setView(center, zoom ?? map.getZoom(), { animate: false }),
        contains: (position) => map.getBounds().contains(position),
        fit(places) {
            if (places.length === 1) {
                map.setView(places[0], view.zoom, { animate: false });
            } else {
                map.fitBounds(L.latLngBounds(places), { padding: [32, 32], maxZoom: view.zoom, animate: false });
            }
        },
        setMarkers(list) {
            markers.clearLayers();

            list.forEach((item) => {
                const marker = L.marker(item.position, { icon: pin(), draggable: Boolean(item.onDrag), title: item.title, zIndexOffset: 1000 });

                if (item.content) {
                    marker.bindPopup(item.content);
                }

                if (item.onDrag) {
                    marker.on('dragend', () => item.onDrag(at(marker.getLatLng())));
                }

                markers.addLayer(marker);
            });
        },
        setAreas(list) {
            areas.clearLayers();

            list.filter((corners) => corners.length > 1).forEach((corners) => {
                areas.addLayer(L.polygon(corners, { color: COLOR, weight: 3, fillOpacity: 0.15, interactive: false }));
            });
        },
        setHandles(corners, onDrag) {
            handles.clearLayers();

            corners.forEach((position, index) => {
                const handle = L.marker(position, { icon: corner(), draggable: true, keyboard: false, zIndexOffset: 2000 });
                handle.on('dragend', () => onDrag(index, at(handle.getLatLng())));
                handles.addLayer(handle);
            });
        },
        onClick(handler) {
            map.on('click', (event) => handler(at(event.latlng)));
        },
        async search(text) {
            const address = new URL(config.search, window.location.href);
            Object.entries({ format: 'jsonv2', limit: '5', 'accept-language': config.language, q: text })
                .forEach(([name, value]) => address.searchParams.set(name, value));
            const response = await fetch(address, { headers: { Accept: 'application/json' } });

            if (!response.ok) {
                throw new Error(`The address search answered ${response.status}.`);
            }

            return (await response.json()).map((found) => ({
                position: place(Number(found.lat), Number(found.lon)),
                label: found.display_name,
            }));
        },
        resize: () => map.invalidateSize(),
        destroy: () => map.remove(),
    };
}
