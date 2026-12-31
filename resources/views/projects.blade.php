<x-account-page title="Mis proyectos">
    <x-hb.header title="Mis proyectos" />
    @if (session('status'))
        <x-hb.notice>{{ session('status') }}</x-hb.notice>
    @endif

    @if ($projects === [])
        @can('administer-organization')
            <x-hb.empty-state>Todavía no estás en ningún proyecto. En «Configuración» puedes crear uno o ponerte en uno que ya exista.</x-hb.empty-state>
            <p><x-hb.button variant="primary" large block :href="route('settings')">Ir a Configuración</x-hb.button></p>
        @else
            <x-hb.empty-state>Todavía no estás en ningún proyecto. Pídele a quien administra tu organización que te añada.</x-hb.empty-state>
        @endcan
    @else
        <ul class="page-records" aria-label="Proyectos en los que estás">
            @foreach ($projects as $project)
                <li data-project="{{ $project->id }}">
                    <x-hb.card class="page-record">
                        <h2 class="hb-heading"><a href="{{ route('projects.show', $project->id) }}">{{ $project->name }}</a></h2>
                        <p class="page-badges"><x-hb.badge variant="accent">{{ $project->role->label() }}</x-hb.badge></p>
                    </x-hb.card>
                </li>
            @endforeach
        </ul>
    @endif
</x-account-page>
