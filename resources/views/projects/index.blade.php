<x-account-page title="Proyectos">
    <x-hb.header title="Proyectos" />

    @if (session('status'))
        <x-hb.notice>{{ session('status') }}</x-hb.notice>
    @endif
    @if ($errors->getBag('project')->isNotEmpty())
        <x-hb.notice type="error">No se ha guardado. Revisa el campo señalado.</x-hb.notice>
    @endif

    @if ($projects->isEmpty())
        <x-hb.empty-state>Todavía no hay proyectos. Crea el primero con el formulario de abajo.</x-hb.empty-state>
    @else
        <ul class="page-records" aria-label="Proyectos de la organización">
            @foreach ($projects as $project)
                <li data-project="{{ $project->id }}">
                    <x-hb.card class="page-record">
                        <h2 class="hb-heading"><a href="{{ route('projects.manage.show', $project->id) }}">{{ $project->name }}</a></h2>
                        @include('projects.team', ['members' => $members[$project->id] ?? []])
                    </x-hb.card>
                </li>
            @endforeach
        </ul>
    @endif

    <x-hb.card aria-labelledby="create-title">
        <h2 class="hb-heading" id="create-title">Nuevo proyecto</h2>
        <form class="page-form" method="post" action="{{ route('projects.manage.store') }}" novalidate>
            @csrf
            @include('projects.fields', [
                'leaderHint' => null,
                'deputyHint' => 'Puede hacer lo mismo que quien lidera.',
                'membersHint' => 'Sin marcar a quien lo lidera ni a quien lo suple.',
            ])
            <x-hb.button type="submit" variant="primary" large block>Crear proyecto</x-hb.button>
        </form>
    </x-hb.card>
</x-account-page>
