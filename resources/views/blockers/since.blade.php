{{-- Lo que se le ha hecho a un bloqueo, con lo que cambió cada vez y el motivo si lo hay. --}}
@foreach ($entries as $entry)
    <li>
        {{ $entry->what }} <span class="hb-muted">el {{ $entry->when }}</span>
        @includeWhen($entry->changes !== [], 'blockers.changes', ['changes' => $entry->changes])
        @if ($entry->reason !== null)
            <p class="page-inset page-text">{{ $entry->reason }}</p>
        @endif
    </li>
@endforeach
