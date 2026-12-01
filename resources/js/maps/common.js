/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/*
 * What the providers share. The blue and its white outline are told apart on
 * any map tile, and a corner of an area differs from a marker by its shape.
 */

export const COLOR = '#1d4ed8';

/** A place on the map, rounded to some ten centimetres. */
export const place = (latitude, longitude) => [Number(latitude.toFixed(6)), Number(longitude.toFixed(6))];

/** South-west and north-east corners of the places. */
export const bounds = (places) => [
    [Math.min(...places.map((at) => at[0])), Math.min(...places.map((at) => at[1]))],
    [Math.max(...places.map((at) => at[0])), Math.max(...places.map((at) => at[1]))],
];

/** Text for a provider that takes HTML. */
export function escapeHtml(text) {
    const element = document.createElement('div');
    element.textContent = text;

    return element.innerHTML;
}

const scripts = new Map();

/**
 * Loads a provider's script once for the page. `ready(resolve, reject)` runs
 * when the script has arrived, or before it does when the script itself
 * announces that it is ready. A failed load is tried again by the next map.
 */
export function loadScript(address, ready, announced = false) {
    if (!scripts.has(address)) {
        scripts.set(address, new Promise((resolve, reject) => {
            const script = document.createElement('script');
            const timer = setTimeout(() => fail(new Error('The map script did not answer.')), 20000);
            const done = (value) => {
                clearTimeout(timer);
                resolve(value);
            };
            function fail(error) {
                clearTimeout(timer);
                scripts.delete(address);
                script.remove();
                reject(error);
            }

            script.src = address;
            script.async = true;
            script.onerror = () => fail(new Error('The map script could not be loaded.'));

            if (announced) {
                ready(done, fail);
            } else {
                script.onload = () => ready(done, fail);
            }

            document.head.appendChild(script);
        }));
    }

    return scripts.get(address);
}

/** The provider's script address with the parameters added to it. */
export function scriptAddress(config, parameters) {
    const address = new URL(config.script, window.location.href);

    Object.entries(parameters).forEach(([name, value]) => address.searchParams.set(name, value));

    return address.toString();
}
