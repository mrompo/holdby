{{-- Un bloqueo entero, para el equipo de su proyecto. Lo que ha escrito una persona se enseña siempre como texto. --}}
<x-account-page :title="$blocker->stopped">
    <x-hb.header :title="$blocker->stopped" :subtitle="$blocker->project->name" />

    <p><x-hb.button icon="back" :href="route('projects.show', $blocker->project_id)">Volver al proyecto</x-hb.button></p>

    @if (session('status'))
        <x-hb.notice>{{ session('status') }}</x-hb.notice>
    @endif
    @if (session('problem'))
        <x-hb.notice type="error">{{ session('problem') }}</x-hb.notice>
    @endif

    <x-hb.card class="page-record" aria-labelledby="context-title">
        <p><x-hb.badge variant="stopped">{{ $blocker->status->label() }}</x-hb.badge></p>
        <h2 class="hb-heading" id="context-title">Qué hace falta</h2>
        @include('blockers.content')
        @if ($canApprove || $canCorrect || $decisions !== [])
            <div class="hb-row">
                @if ($canApprove)
                    <x-hb.button variant="primary" :href="route('blockers.approve', $blocker->id)">Aprobar</x-hb.button>
                @endif
                @if ($canCorrect)
                    <x-hb.button :href="route('blockers.edit', $blocker->id)">Corregir</x-hb.button>
                @endif
                @foreach ($decisions as $decision)
                    <x-hb.button :href="route('blockers.turn-down', [$blocker->id, $decision->value])">{{ ucfirst($decision->value) }}</x-hb.button>
                @endforeach
            </div>
        @endif
    </x-hb.card>

    @if ($whyNot !== null)
        <x-hb.card class="page-record" aria-labelledby="reason-title">
            <h2 class="hb-heading" id="reason-title">Por qué se ha {{ mb_strtolower($blocker->status->label()) }}</h2>
            <p class="page-text">{{ $whyNot }}</p>
        </x-hb.card>
    @endif

    @if ($blocker->status === \App\Domain\Blockers\BlockerStatus::Waiting)
        <x-hb.card class="page-record" aria-labelledby="waiting-title">
            <h2 class="hb-heading" id="waiting-title">A quién se espera</h2>
            <x-hb.facts>
                <div><dt>Persona</dt><dd>{{ $blocker->assignee->name }}</dd></div>
                <div><dt>Área</dt><dd>{{ $blocker->area->name }}</dd></div>
                <div><dt>Fecha límite</dt><dd>{{ \App\Http\LocalTime::day($blocker->deadline) }}</dd></div>
                <div><dt>Resumen para toda la organización</dt><dd>{{ $blocker->summary }}</dd></div>
            </x-hb.facts>
            <p>HoldBy todavía no avisa a nadie: díselo tú.</p>
        </x-hb.card>
    @endif

    <x-hb.card class="page-record" aria-labelledby="suggestions-title">
        <h2 class="hb-heading" id="suggestions-title">Sugerencias</h2>
        @if (in_array($blocker->status, [\App\Domain\Blockers\BlockerStatus::PendingApproval, \App\Domain\Blockers\BlockerStatus::Returned], true))
            <p class="hb-muted">Quien lo apruebe decidirá el área, la persona y la fecha.</p>
        @endif
        <x-hb.facts>
            <div><dt>Área sugerida</dt><dd>{{ $blocker->suggestedArea->name ?? 'Ninguna' }}</dd></div>
            <div><dt>Fecha sugerida</dt><dd>{{ $blocker->suggested_deadline === null ? 'Ninguna' : \App\Http\LocalTime::day($blocker->suggested_deadline) }}</dd></div>
        </x-hb.facts>
    </x-hb.card>

    <x-hb.card class="page-record" aria-labelledby="history-title">
        <h2 class="hb-heading" id="history-title">Historial</h2>
        <ol class="page-history">
            @include('blockers.since', ['entries' => $history])
        </ol>
    </x-hb.card>
</x-account-page>
