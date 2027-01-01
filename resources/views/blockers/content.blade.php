{{-- Lo que dice un bloqueo, para su equipo. Lo que ha escrito una persona se enseña siempre como texto. --}}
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
