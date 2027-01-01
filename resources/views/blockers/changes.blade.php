{{-- Qué ha cambiado en un bloqueo, con lo que ponía antes y lo que pone después (RF-18). --}}
<x-hb.facts class="page-inset page-changes">
    @foreach ($changes as $change)
        <div>
            <dt>{{ $change['label'] }}</dt>
            <dd class="page-text"><span class="hb-muted">Antes:</span>{{ $change['before'] }}</dd>
            <dd class="page-text"><span class="hb-muted">Después:</span>{{ $change['after'] }}</dd>
            @if ($change['unseen'])
                <dd class="hb-muted">Solo cambian los espacios, los saltos de línea o caracteres que por sí solos no se ven.</dd>
            @endif
        </div>
    @endforeach
</x-hb.facts>
