{{--
    This file is part of Atrium (https://github.com/AlveBy/atrium).
    Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
--}}
{{-- Draws texts with embeds while a section, a component and a loop are open. --}}
@extends('acme::embeds.layout')
@section('title', 'About us')
@push('scripts')<script>before</script>@endpush
@section('content')
    @component('acme::embeds.box')
        @foreach ($texts as $text)
            <li>{{ $loop->iteration }}: @embeds($text) @if ($loop->last) last @endif</li>
        @endforeach
    @endcomponent
    @push('scripts')<script>after</script>@endpush
@endsection
