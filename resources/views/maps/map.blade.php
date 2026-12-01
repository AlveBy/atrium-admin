{{--
    This file is part of Atrium (https://github.com/AlveBy/atrium).
    Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
--}}
{{--
    <x-atrium::map> (Atrium\Admin\Maps\MapComponent). The script shows the
    canvas and draws the map when it comes near the screen; once drawn, the
    list is there for screen readers and shows again while the keyboard is in
    it. Without a map the list stays.
--}}
<div {{ $attributes->merge(['class' => 'atrium-map-wrap']) }} data-atrium-map="{{ json_encode($map, JSON_THROW_ON_ERROR) }}">
    <div class="atrium-map" data-atrium-map-canvas role="group" aria-label="{{ $name }}" style="height: {{ $height }}px" hidden></div>
    <p class="atrium-map-error" data-atrium-map-error role="alert" hidden>⚠ {{ __('atrium::maps.failed') }}</p>
    <ul class="atrium-map-list" data-atrium-map-list>
        @foreach ($pins as $pin)
            <li>
                @if ($pin->url !== null)
                    <a href="{{ $pin->url }}">{{ $pin->title !== '' ? $pin->title : $pin->url }}</a>
                @elseif ($pin->title !== '')
                    {{ $pin->title }}
                @elseif ($pin->location->address === '')
                    {{ $pin->location->latitude }}, {{ $pin->location->longitude }}
                @endif
                @if ($pin->location->address !== '')
                    <span>{{ $pin->location->address }}</span>
                @endif
            </li>
        @endforeach
    </ul>
</div>
@once
    <style>
        .atrium-map { position: relative; z-index: 0; box-sizing: border-box; width: 100%; overflow: hidden; border: 1px solid #6b7280; border-radius: .5rem; background: #f3f4f6; }
        .atrium-map[hidden], .atrium-map-error[hidden] { display: none; }
        .atrium-map-error { font-weight: 600; }
        .atrium-map-popup { color: #1f2937; }
        .atrium-map-popup a { color: #1d4ed8; font-weight: 600; text-decoration: underline; }
        [data-atrium-map-state="ready"] > .atrium-map-list:not(:focus-within) { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
    </style>
    {{ $script() }}
@endonce
