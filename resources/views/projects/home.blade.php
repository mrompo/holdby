{{-- La página de un proyecto, para su equipo. Lo que se trabaja en él va debajo del equipo. --}}
<x-account-page :title="$project->name">
    <x-hb.header :title="$project->name" :subtitle="$role === null ? null : 'Tu rol: '.$role->label()" />

    <p><x-hb.button icon="back" :href="route('projects')">Volver a mis proyectos</x-hb.button></p>

    @if (session('status'))
        <x-hb.notice>{{ session('status') }}</x-hb.notice>
    @endif
    @if ($errors->getBag('member')->isNotEmpty())
        {{-- Si ya no queda a quién añadir, no hay ningún campo que señalar. --}}
        <x-hb.notice type="error">{{ $full || ! $choices ? $errors->getBag('member')->first() : 'No se ha guardado. Revisa el campo señalado.' }}</x-hb.notice>
    @endif

    <x-hb.card class="page-record" aria-labelledby="team-title">
        <h2 class="hb-heading" id="team-title">Equipo</h2>
        @include('projects.team', ['members' => $members, 'showInactive' => false])
        @if ($choices !== null && $full)
            <p class="hb-muted">No cabe nadie más: un proyecto tiene {{ $maxMembers }} miembros como máximo.</p>
        @elseif ($choices === [])
            <p class="hb-muted">No hay nadie más a quien añadir. Solo se puede añadir a quien ya ha activado su cuenta.</p>
        @elseif ($choices !== null)
            <x-hb.disclosure :open="$errors->getBag('member')->isNotEmpty()">
                <x-slot:label>Añadir a alguien</x-slot>
                <form class="page-form" method="post" action="{{ route('projects.members.add', $project->id) }}" novalidate>
                    @csrf
                    <x-hb.select name="person" label="Persona" empty="Elige a una persona" :options="$choices"
                        hint="Entrará como miembro: podrá ver el proyecto y crear en él, pero no aprobar."
                        :error="$errors->getBag('member')->first('person')" :autofocus="$errors->getBag('member')->isNotEmpty()" />
                    <x-hb.button type="submit" variant="primary">Añadir al proyecto</x-hb.button>
                </form>
            </x-hb.disclosure>
        @endif
    </x-hb.card>

    @include('projects.work')
</x-account-page>
