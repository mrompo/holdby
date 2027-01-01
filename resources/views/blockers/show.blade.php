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
        <x-hb.facts>
            <div>
                <dt>Feature</dt>
                <dd>{{ $blocker->feature->name }}</dd>
                @if ($blocker->feature->task_url !== null)
                    <dd><a href="{{ $blocker->feature->task_url }}" rel="noopener noreferrer">Ver en la herramienta de tareas</a></dd>
                @endif
            </div>
            <div><dt>Qué hay que decidir</dt><dd class="page-text">{{ $blocker->decision }}</dd></div>
            <div><dt>Qué necesita saber quien responde</dt><dd class="page-text">{{ $blocker->context }}</dd></div>
            <div><dt>Qué pasa si no llega</dt><dd class="page-text">{{ $blocker->consequence }}</dd></div>
            <div>
                <dt>Cómo se responde</dt>
                @if ($blocker->options->isEmpty())
                    <dd>Con texto libre</dd>
                @else
                    <dd>Eligiendo una de estas opciones:</dd>
                    <dd>
                        <ol class="page-answers">
                            @foreach ($blocker->options as $option)
                                <li>{{ $option->text }} @if ($option->is_recommended)<x-hb.badge variant="accent">Recomendada</x-hb.badge>@endif</li>
                            @endforeach
                        </ol>
                    </dd>
                @endif
            </div>
        </x-hb.facts>
        @if ($canCorrect)
            <p><x-hb.button :href="route('blockers.edit', $blocker->id)">Corregir</x-hb.button></p>
        @endif
    </x-hb.card>

    <x-hb.card class="page-record" aria-labelledby="suggestions-title">
        <h2 class="hb-heading" id="suggestions-title">Sugerencias</h2>
        <p class="hb-muted">Quien lo apruebe decidirá el área, la persona y la fecha.</p>
        <x-hb.facts>
            <div><dt>Área sugerida</dt><dd>{{ $blocker->suggestedArea->name ?? 'Ninguna' }}</dd></div>
            <div><dt>Fecha sugerida</dt><dd>{{ $blocker->suggested_deadline === null ? 'Ninguna' : \App\Http\LocalTime::day($blocker->suggested_deadline) }}</dd></div>
        </x-hb.facts>
    </x-hb.card>

    <x-hb.card class="page-record" aria-labelledby="history-title">
        <h2 class="hb-heading" id="history-title">Historial</h2>
        <ol class="page-history">
            @foreach ($history as $entry)
                <li>
                    {{ $entry->what }} <span class="hb-muted">el {{ $entry->when }}</span>
                    @if ($entry->changes !== [])
                        <x-hb.facts class="page-inset page-changes">
                            @foreach ($entry->changes as $change)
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
                    @endif
                </li>
            @endforeach
        </ol>
    </x-hb.card>
</x-account-page>
