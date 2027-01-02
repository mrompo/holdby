{{-- Los bloqueos y las features de un proyecto. --}}
<section class="page-blockers" aria-labelledby="pending-title">
    <h2 class="hb-heading" id="pending-title">Por aprobar</h2>
    @if ($pending->isEmpty())
        <x-hb.empty-state>No hay ningún bloqueo por aprobar.{{ $canCreateBlockers ? ' Si algo está parado, crea uno.' : '' }}</x-hb.empty-state>
    @else
        <ul class="page-blockers" aria-labelledby="pending-title">
            @foreach ($pending as $blocker)
                <li>
                    <x-hb.blocker :href="route('blockers.show', $blocker->id)" :title="$blocker->stopped" :place="$blocker->feature->name"
                        wait="Lo creó {{ $blocker->creator->name }} el {{ \App\Http\LocalTime::date($blocker->created_at) }}" />
                </li>
            @endforeach
        </ul>
    @endif
    @if ($canCreateBlockers)
        <p><x-hb.button variant="primary" icon="plus" :href="route('blockers.new', $project->id)">Crear un bloqueo</x-hb.button></p>
    @endif
</section>

@if ($others !== [])
    <section class="page-blockers" aria-labelledby="others-title">
        <h2 class="hb-heading" id="others-title">Los demás</h2>
        <ul class="page-blockers" aria-labelledby="others-title">
            @foreach ($others as $blocker)
                <li>
                    <x-hb.blocker :href="route('blockers.show', $blocker->id)" :title="$blocker->stopped" :place="$blocker->feature->name"
                        :wait="$blocker->status === \App\Domain\Blockers\BlockerStatus::Waiting
                            ? 'Esperando a '.$blocker->assignee->name.', de '.$blocker->area->name.', hasta el '.\App\Http\LocalTime::day($blocker->deadline)
                            : $blocker->status->label()" />
                </li>
            @endforeach
        </ul>
    </section>
@endif

<x-hb.card class="page-record" aria-labelledby="features-title">
    <h2 class="hb-heading" id="features-title">Features</h2>
    @if ($features->isEmpty())
        <p>Todavía no hay ninguna. Agrupan los bloqueos por el trabajo que detienen.</p>
    @else
        <ul class="page-records page-features" aria-labelledby="features-title">
            @foreach ($features as $feature)
                <li>
                    @if ($canCreateFeatures)
                        <a href="{{ route('features.show', $feature->id) }}">{{ $feature->name }}</a>
                    @else
                        <span>{{ $feature->name }}</span>
                    @endif
                    @if ($feature->target_date !== null)
                        <span class="hb-muted">Para el {{ \App\Http\LocalTime::day($feature->target_date) }}</span>
                    @endif
                    @if ($feature->task_url !== null)
                        <span><a href="{{ $feature->task_url }}" rel="noopener noreferrer">Ver en la herramienta de tareas<span class="hb-sr">: {{ $feature->name }}</span></a></span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
    @if ($canCreateFeatures)
        <p><x-hb.button icon="plus" :href="route('features.new', $project->id)">Nueva feature</x-hb.button></p>
    @endif
</x-hb.card>
