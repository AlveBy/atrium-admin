<template>
  <div class="map-field">
    <label v-if="label" :for="name" class="block text-sm font-medium text-fg mb-1">
      {{ label }}
      <span v-if="required" class="text-danger">*</span>
    </label>

    <!--
      The combined input is deliberately the FIRST input in the wrapper:
      generic form drivers (and the browser test harness) fall back to
      `.admin-field input`, and a number input silently discards non-numeric
      keystrokes. Text first keeps "paste the whole thing" working everywhere.
    -->
    <input
      :id="name"
      type="text"
      data-map-value
      :value="combined"
      :placeholder="placeholder || combinedPlaceholder"
      :disabled="disabled"
      :readonly="readonly"
      :class="[INPUT, { 'border-danger': error }]"
      @input="onCombinedInput"
      @change="onCombinedChange"
    />

    <div class="grid grid-cols-2 gap-2 mt-2">
      <div>
        <span class="block text-xs text-muted mb-1">{{ $t('fields.map.latitude') }}</span>
        <!-- step="any" is required: the form has no novalidate, and the default
             step=1 would make 61.79862 invalid and block the whole submit. -->
        <input
          type="number"
          data-map-lat
          step="any"
          :aria-label="$t('fields.map.latitude')"
          :value="lat"
          :placeholder="latPlaceholder"
          :disabled="disabled"
          :readonly="readonly"
          :class="[INPUT, { 'border-danger': error }]"
          @input="onLatInput"
        />
      </div>

      <div>
        <span class="block text-xs text-muted mb-1">{{ $t('fields.map.longitude') }}</span>
        <input
          type="number"
          data-map-lng
          step="any"
          :aria-label="$t('fields.map.longitude')"
          :value="lng"
          :placeholder="lngPlaceholder"
          :disabled="disabled"
          :readonly="readonly"
          :class="[INPUT, { 'border-danger': error }]"
          @input="onLngInput"
        />
      </div>
    </div>

    <div v-if="searchEnabled && editable" class="mt-3">
      <div class="flex gap-2">
        <input
          v-model="query"
          type="search"
          data-map-search
          :aria-label="$t('fields.map.search_label')"
          :placeholder="$t('fields.map.search_label')"
          :class="[INPUT, 'min-w-0 flex-1']"
          @keydown.enter.prevent="search"
        />
        <AdminButton data-map-search-button variant="outline" :loading="searching" :disabled="state !== 'ready'" @click="search">
          {{ $t('fields.map.search') }}
        </AdminButton>
      </div>
      <p v-if="searchProblem" role="status" data-map-search-message class="mt-1 text-sm text-warning-soft-fg">{{ searchProblem }}</p>
      <ul v-if="results.length" data-map-results class="mt-1 divide-y divide-line rounded-md border border-field bg-surface">
        <li v-for="(result, index) in results" :key="index">
          <button type="button" class="block w-full px-3 py-2 text-left text-sm text-fg hover:bg-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-focus" @click="choose(result)">
            {{ result.label }}
          </button>
        </li>
      </ul>
    </div>

    <!-- z-0 keeps the map's own layers under the panel's menus. -->
    <div
      ref="canvas"
      data-map-canvas
      role="group"
      :aria-label="$t('fields.map.canvas', { label: label || name })"
      :data-map-state="state"
      :data-map-provider="map.provider"
      :data-map-drawing="drawing ? '' : null"
      class="map-field-canvas relative z-0 mt-3 h-80 w-full overflow-hidden rounded-md border border-field bg-off"
    ></div>

    <p v-if="state === 'loading'" role="status" class="mt-1 text-sm text-muted">{{ $t('fields.map.loading') }}</p>
    <p v-if="state === 'failed'" role="alert" data-map-error class="mt-1 text-sm font-medium text-danger">⚠ {{ $t('fields.map.failed') }}</p>
    <p v-if="map.chosen && map.chosen !== map.provider" data-map-fallback class="mt-1 text-sm text-warning-soft-fg">
      ⚠ {{ $t('fields.map.fallback', { provider: $t(`maps.providers.${map.chosen}`) }) }}
    </p>
    <p v-if="state === 'ready' && editable" data-map-hint class="mt-1 text-sm text-muted">
      {{ drawing ? $t('fields.map.draw_hint') : $t('fields.map.point_hint') }}
    </p>

    <div v-if="areaEnabled && editable" class="mt-2 flex flex-wrap items-center gap-2">
      <AdminButton data-map-draw size="sm" variant="outline" :aria-pressed="drawing ? 'true' : 'false'" :disabled="state !== 'ready'" @click="toggleDrawing">
        {{ drawLabel }}
      </AdminButton>
      <AdminButton v-if="drawing && corners.length" data-map-undo size="sm" variant="outline" @click="undoCorner">
        {{ $t('fields.map.undo_corner') }}
      </AdminButton>
      <AdminButton v-if="corners.length" data-map-area-remove size="sm" variant="outline" @click="removeArea">
        {{ $t('fields.map.remove_area') }}
      </AdminButton>
      <span v-if="drawing || corners.length" data-map-corners class="text-sm text-muted">{{ $t('fields.map.corners', { count: corners.length }) }}</span>
    </div>

    <div v-if="address !== null" class="mt-3">
      <label :for="`${name}-address`" class="block text-xs text-muted mb-1">{{ $t('fields.map.address') }}</label>
      <input
        :id="`${name}-address`"
        type="text"
        data-map-address
        :value="address"
        :disabled="disabled"
        :readonly="readonly"
        :class="INPUT"
        @input="onAddressInput"
      />
    </div>

    <div class="mt-2 flex items-center gap-3">
      <a
        v-if="mapUrl"
        :href="mapUrl"
        target="_blank"
        rel="noopener noreferrer"
        data-map-link
        class="text-sm text-accent hover:text-accent-soft-fg"
      >
        {{ $t('fields.map.open_on_map') }}
      </a>

      <button
        v-if="hasValue && editable"
        type="button"
        data-map-clear
        class="text-sm text-muted hover:text-danger"
        @click="clear"
      >
        {{ $t('fields.clear') }}
      </button>
    </div>

    <p v-if="showParseWarning" class="mt-1 text-sm text-warning-soft-fg">
      {{ $t('fields.map.parse_error', { example: '55.7558,37.6173' }) }}
    </p>

    <p v-if="hint && !error" class="mt-1 text-sm text-muted">{{ hint }}</p>
    <p v-if="error" class="mt-1 text-sm text-danger">{{ error }}</p>
  </div>
</template>

<script setup>
/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';
import AdminButton from '../UI/AdminButton.vue';
import { createMap } from '../../../maps';
import { place } from '../../../maps/common';
import { t } from '../../../Support/i18n';

/*
 * MapField — a point on a map, and an area around it when the field allows.
 *
 * Storage contract (see Atrium\Admin\Maps\Location): "lat,lng" strings — what
 * rows migrated from Bitrix hold — or an object {lat, lng, area, address}. A
 * value is given back in the shape it came in and typed numbers are never
 * reformatted; only an area turns a string into an object, and removing the
 * area turns it back.
 *
 * The map loads when the field first comes into view. Without it (offline, a
 * refused key) the inputs work on their own.
 */

const props = defineProps({
  modelValue: { type: [String, Number, Object, Array], default: null },

  // Standard field payload (declared so it does not leak into the DOM).
  name: { type: String, default: '' },
  label: { type: String, default: '' },
  type: { type: String, default: 'map' },
  component: { type: String, default: null },
  required: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  readonly: { type: Boolean, default: false },
  hint: { type: String, default: null },
  placeholder: { type: String, default: null },
  default: { type: [String, Number, Object, Array], default: null },
  attributes: { type: Object, default: () => ({}) },
  tab: { type: String, default: null },
  tabOrder: { type: Number, default: null },
  error: { type: String, default: null },

  // MapField-specific props (see MapField::getFieldProps()).
  map: { type: Object, default: () => ({ provider: 'osm' }) },
  defaultLat: { type: [Number, String], default: null },
  defaultLng: { type: [Number, String], default: null },
  defaultZoom: { type: [Number, String], default: null },
  searchEnabled: { type: Boolean, default: false },
  areaEnabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const INPUT = 'w-full border border-field rounded-md bg-surface px-3 py-2 text-sm text-fg focus:outline-none focus:ring-1 focus:ring-focus focus:border-focus';
const COORD_RE = /^-?\d+(\.\d+)?$/;
// How close a found address is shown.
const FOUND_ZOOM = 16;

// The coordinates are STRINGS. Never numbers — Number("55.100") would come
// back out as "55.1" and silently change stored precision.
const lat = ref('');
const lng = ref('');
const combined = ref('');
const corners = ref([]);
// Null for a value that has no address of its own.
const address = ref(null);

// The shape the value came in: 'text', 'object' or 'json' (an object kept as
// text), the other keys of such an object and the names of its coordinates.
let shape = 'text';
let others = {};
let keys = { lat: 'lat', lng: 'lng' };

// Guards the watcher against the component's own emit: while the user types
// "55." into the latitude box we emit "55.," and it echoes straight back.
// Re-parsing that echo would blank the box mid-keystroke.
let lastEmitted;

function decode(text) {
  if (!text.startsWith('{')) {
    return null;
  }

  try {
    return JSON.parse(text);
  } catch {
    return null;
  }
}

/** A coordinate as typed, if a number input can hold it. */
function coordinate(value) {
  const text = value === null || value === undefined ? '' : String(value).trim();

  return { text, ok: COORD_RE.test(text) };
}

/** Whatever the backend might hand us, as {lat, lng, raw, ok}. Never throws. */
function fromParts(rawLat, rawLng, parts = 2) {
  const a = coordinate(rawLat);
  const b = coordinate(rawLng);

  return {
    // A number input blanks a value it considers invalid, so keep the ref in
    // step with the DOM rather than letting the two drift apart.
    lat: a.ok ? a.text : '',
    lng: b.ok ? b.text : '',
    raw: a.text === '' && b.text === '' ? '' : `${a.text},${b.text}`,
    ok: a.ok && b.ok && parts === 2,
  };
}

function parseText(value) {
  // Some legacy rows were stored with their JSON quotes baked in.
  const raw = String(value).trim().replace(/^"+|"+$/g, '').trim();
  const parts = raw.split(',');

  return { ...fromParts(parts[0], parts[1], parts.length), raw };
}

/** The corners of a stored area; none unless all of at least three are places. */
function parseArea(area) {
  if (!Array.isArray(area) || area.length < 3) {
    return [];
  }

  const places = area.map((corner) => [Number(corner?.[0] ?? corner?.lat), Number(corner?.[1] ?? corner?.lng)]);

  return places.every((corner) => corner.every(Number.isFinite)) ? places : [];
}

function applyValue(value) {
  const json = typeof value === 'string' ? decode(value.trim()) : null;
  const object = json ?? (value !== null && typeof value === 'object' && !Array.isArray(value) ? value : null);
  let parsed;

  shape = 'text';
  others = {};
  keys = { lat: 'lat', lng: 'lng' };

  if (object) {
    shape = json ? 'json' : 'object';
    keys = { lat: 'latitude' in object ? 'latitude' : 'lat', lng: 'longitude' in object ? 'longitude' : 'lon' in object ? 'lon' : 'lng' };
    const { [keys.lat]: rawLat, [keys.lng]: rawLng, area, address: text, ...rest } = object;
    others = rest;
    parsed = fromParts(rawLat ?? object[0], rawLng ?? object[1]);
    corners.value = parseArea(area);
    address.value = typeof text === 'string' ? text : null;
  } else {
    parsed = Array.isArray(value) ? fromParts(value[0], value[1]) : parseText(value ?? '');
    corners.value = [];
    address.value = null;
  }

  lat.value = parsed.lat;
  lng.value = parsed.lng;
  combined.value = parsed.raw;
}

watch(
  () => props.modelValue,
  (value) => {
    if (lastEmitted === undefined || JSON.stringify(value) !== lastEmitted) {
      applyValue(value);
    }
  },
  { immediate: true },
);

function emitValue(value) {
  lastEmitted = JSON.stringify(value);
  emit('update:modelValue', value);
}

/** What the state is worth in the shape of the value. */
function composed() {
  const text = combined.value.trim();

  if (text === '') {
    return null;
  }

  const parsed = parseText(text);
  const area = corners.value.length >= 3 ? corners.value : null;

  // A half-typed pair goes as it is rather than being dropped.
  if ((shape === 'text' && !area) || !parsed.ok) {
    return text;
  }

  const object = { ...others, [keys.lat]: Number(parsed.lat), [keys.lng]: Number(parsed.lng) };

  if (area) {
    object.area = area;
  }

  if (address.value !== null) {
    object.address = address.value;
  }

  return shape === 'json' ? JSON.stringify(object) : object;
}

const push = () => emitValue(composed());

/** The combined text from the two numeric boxes. */
function joinParts() {
  const a = lat.value.trim();
  const b = lng.value.trim();
  combined.value = a === '' && b === '' ? '' : `${a},${b}`;
  push();
}

function onLatInput(event) {
  lat.value = event.target.value;
  joinParts();
}

function onLngInput(event) {
  lng.value = event.target.value;
  joinParts();
}

function onCombinedInput(event) {
  combined.value = event.target.value;

  const parsed = parseText(combined.value);
  lat.value = parsed.lat;
  lng.value = parsed.lng;
  push();
}

/** On blur, tidy up "55.1, 37.2" → "55.1,37.2" — but only when unambiguous. */
function onCombinedChange() {
  const parsed = parseText(combined.value);

  if (parsed.ok && `${parsed.lat},${parsed.lng}` !== combined.value) {
    combined.value = `${parsed.lat},${parsed.lng}`;
    push();
  }
}

function onAddressInput(event) {
  address.value = event.target.value;
  push();
}

function setPoint([latitude, longitude]) {
  lat.value = String(latitude);
  lng.value = String(longitude);
  joinParts();
}

function clear() {
  lat.value = '';
  lng.value = '';
  combined.value = '';
  corners.value = [];
  drawing.value = false;

  if (address.value !== null) {
    address.value = '';
  }

  push();
}

const parsed = computed(() => parseText(combined.value));

/** [latitude, longitude] when the value is a place on Earth. */
const point = computed(() => {
  const [a, b] = [Number(parsed.value.lat), Number(parsed.value.lng)];

  return parsed.value.ok && Math.abs(a) <= 90 && Math.abs(b) <= 180 ? [a, b] : null;
});

const hasValue = computed(() => combined.value !== '');

const showParseWarning = computed(() => hasValue.value && !point.value);

const editable = computed(() => !props.disabled && !props.readonly);

const mapUrl = computed(() => {
  if (!point.value) {
    return null;
  }

  const [a, b] = [parsed.value.lat, parsed.value.lng];
  const query = encodeURIComponent(`${a},${b}`);
  const zoom = Number(props.defaultZoom);
  // The provider the site chose: its page needs no key.
  const provider = props.map.chosen ?? props.map.provider;

  if (provider === 'google') {
    return `https://www.google.com/maps/search/?api=1&query=${query}`;
  }

  if (provider === 'yandex') {
    // `text=` takes lat,lng — the same order we store. Yandex's `ll=`/`pt=`
    // params take LONGITUDE first, so they would need a swap; this does not.
    return `https://yandex.ru/maps/?text=${query}${zoom > 0 ? `&z=${zoom}` : ''}`;
  }

  return `https://www.openstreetmap.org/?mlat=${a}&mlon=${b}#map=${zoom > 0 ? zoom : 15}/${a}/${b}`;
});

// Defaults are placeholder text only. Pre-filling them would stamp Moscow onto
// every record whose coordinates are NULL the first time the form is saved.
const latPlaceholder = computed(() => (props.defaultLat === null ? '55.7558' : String(props.defaultLat)));
const lngPlaceholder = computed(() => (props.defaultLng === null ? '37.6173' : String(props.defaultLng)));
const combinedPlaceholder = computed(() => `${latPlaceholder.value},${lngPlaceholder.value}`);

/* The map. */

const canvas = ref(null);
const driver = shallowRef(null);
const state = ref('idle');
const drawing = ref(false);
let seen = null;
let sized = null;
let gone = false;

const drawLabel = computed(() => {
  if (drawing.value) {
    return t('fields.map.finish_area');
  }

  return corners.value.length ? t('fields.map.edit_area') : t('fields.map.draw_area');
});

function draw() {
  if (!driver.value) {
    return;
  }

  driver.value.setMarkers(point.value ? [{
    position: point.value,
    title: props.label || t('fields.map.point'),
    onDrag: editable.value ? setPoint : null,
  }] : []);
  driver.value.setAreas([corners.value]);
  driver.value.setHandles(drawing.value ? corners.value : [], moveCorner);
}

function onMapClick(position) {
  if (!editable.value) {
    return;
  }

  if (drawing.value) {
    corners.value = [...corners.value, position];
    push();
  } else {
    setPoint(position);
  }
}

function moveCorner(index, position) {
  corners.value = corners.value.map((corner, at) => (at === index ? position : corner));
  push();
}

function toggleDrawing() {
  if (!drawing.value) {
    drawing.value = true;

    return;
  }

  drawing.value = false;

  if (corners.value.length < 3) {
    corners.value = [];
    push();
  } else if (!point.value) {
    // An area has to have its point: the middle of its corners, to be moved.
    const middle = (axis) => corners.value.reduce((sum, corner) => sum + corner[axis], 0) / corners.value.length;
    setPoint(place(middle(0), middle(1)));
  }
}

function undoCorner() {
  corners.value = corners.value.slice(0, -1);
  push();
}

function removeArea() {
  corners.value = [];
  drawing.value = false;
  push();
}

watch([point, corners, drawing, editable], draw);

// A place typed in is brought into view.
watch(point, (position) => {
  if (driver.value && position && !driver.value.contains(position)) {
    driver.value.setView(position);
  }
});

async function start() {
  state.value = 'loading';

  try {
    const created = await createMap(canvas.value, props.map, {
      center: point.value ?? [Number(latPlaceholder.value), Number(lngPlaceholder.value)],
      zoom: Number(props.defaultZoom) || 10,
      onError: () => { state.value = 'failed'; },
    });

    if (gone) {
      created.destroy();

      return;
    }

    driver.value = created;
    created.onClick(onMapClick);

    if (corners.value.length) {
      created.fit(point.value ? [...corners.value, point.value] : corners.value);
    }

    draw();

    // A refused key may have said so while the map was being made.
    if (state.value === 'loading') {
      state.value = 'ready';
    }
  } catch (problem) {
    console.error(problem);
    state.value = 'failed';
  }
}

onMounted(() => {
  // Not before the field is seen: a hidden tab has no size to draw a map in.
  seen = new IntersectionObserver((entries) => {
    if (entries.some((entry) => entry.isIntersecting)) {
      seen.disconnect();
      start();
    }
  });
  seen.observe(canvas.value);
  sized = new ResizeObserver(() => driver.value?.resize());
  sized.observe(canvas.value);
});

onBeforeUnmount(() => {
  gone = true;
  seen?.disconnect();
  sized?.disconnect();
  driver.value?.destroy();
});

/* Address search. */

const query = ref('');
const results = ref([]);
const searching = ref(false);
const searchProblem = ref('');

async function search() {
  const text = query.value.trim();

  if (!text || !driver.value || searching.value) {
    return;
  }

  searching.value = true;
  results.value = [];
  searchProblem.value = '';

  try {
    results.value = await driver.value.search(text);

    if (!results.value.length) {
      searchProblem.value = t('fields.map.nothing_found');
    }
  } catch (problem) {
    console.error(problem);
    searchProblem.value = t('fields.map.search_failed');
  } finally {
    searching.value = false;
  }
}

function choose(result) {
  if (address.value !== null) {
    address.value = result.label;
  }

  setPoint(result.position);
  driver.value.setView(result.position, Math.max(Number(props.defaultZoom) || 0, FOUND_ZOOM));
  results.value = [];
}
</script>

<style scoped>
.map-field-canvas[data-map-drawing] :deep(.leaflet-grab) {
  cursor: crosshair;
}
</style>
