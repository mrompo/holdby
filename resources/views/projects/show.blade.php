<x-account-page :title="$project->name">
    <x-hb.header :title="$project->name" />

    <p><x-hb.button icon="back" :href="route('projects.manage')">Volver a proyectos</x-hb.button></p>

    @if ($errors->getBag('project')->isNotEmpty())
        <x-hb.notice type="error">No se ha guardado. Revisa el campo señalado.</x-hb.notice>
    @endif
    @if ($changed !== null)
        <x-hb.notice type="error">Otra persona ha cambiado este proyecto mientras lo hacías. No se ha guardado nada.</x-hb.notice>
        <x-hb.card class="page-record" aria-labelledby="now-title">
            <h2 class="hb-heading" id="now-title">Así está ahora</h2>
            <p>{{ $project->name }}</p>
            @include('projects.team', ['members' => $changed])
            <p>Abajo tienes tus cambios sobre lo que hay ahora. Revísalos y vuelve a guardar.</p>
        </x-hb.card>
    @endif

    <x-hb.card aria-labelledby="edit-title">
        <h2 class="hb-heading" id="edit-title">Nombre y equipo</h2>
        <form class="page-form" method="post" action="{{ route('projects.manage.update', $project->id) }}" novalidate>
            @csrf
            <input type="hidden" name="current_name" value="{{ $seen->name }}">
            <input type="hidden" name="current_leader" value="{{ $seen->leaderId }}">
            <input type="hidden" name="current_deputy" value="{{ $seen->deputyId }}">
            <input type="hidden" name="current_members" value="{{ implode(',', $seen->memberIds) }}">
            @include('projects.fields', [
                'leaderHint' => 'Si eliges a otra persona, quien lo lidera ahora queda como miembro.',
                'deputyHint' => 'Puede hacer lo mismo que quien lidera. Si lo cambias, quien lo suple ahora queda como miembro.',
                'membersHint' => 'Quien desmarques deja de ver el proyecto al momento.',
            ])
            <x-hb.button type="submit" variant="primary" large block>Guardar proyecto</x-hb.button>
        </form>
    </x-hb.card>
</x-account-page>
