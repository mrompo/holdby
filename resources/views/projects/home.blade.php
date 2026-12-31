{{-- La página de un proyecto, para su equipo. Lo que se trabaja en él va debajo del equipo. --}}
<x-account-page :title="$project->name">
    <x-hb.header :title="$project->name" :subtitle="$role === null ? null : 'Tu rol: '.$role->label()" />

    <p><x-hb.button icon="back" :href="route('projects')">Volver a mis proyectos</x-hb.button></p>

    @if (session('status'))
        <x-hb.notice>{{ session('status') }}</x-hb.notice>
    @endif

    <x-hb.card class="page-record" aria-labelledby="team-title">
        <h2 class="hb-heading" id="team-title">Equipo</h2>
        @include('projects.team', ['members' => $members, 'showInactive' => false])
    </x-hb.card>

    @include('projects.work')
</x-account-page>
