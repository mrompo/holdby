@props(['href', 'title', 'place', 'wait'])
{{-- Un bloqueo en una lista: qué está parado, dónde y desde cuándo. --}}
<a {{ $attributes->class('hb-blocker') }} href="{{ $href }}">
    <x-hb.status icon="pause" class="hb-status--stopped" />
    <span class="hb-blocker__body">
        <span class="hb-blocker__main">
            <span class="hb-blocker__title">{{ $title }}</span>
            <span class="hb-blocker__place">{{ $place }}</span>
        </span>
        <span class="hb-blocker__wait">{{ $wait }}</span>
    </span>
</a>
