<x-account-page title="Nueva feature">
    <x-hb.header title="Nueva feature" :subtitle="$project->name" />

    <p><x-hb.button icon="back" :href="route('projects.show', $project->id)">Volver al proyecto</x-hb.button></p>

    @if ($errors->isNotEmpty())
        <x-hb.notice type="error">No se ha guardado. Revisa el campo señalado.</x-hb.notice>
    @endif

    <x-hb.card>
        <form class="page-form" method="post" action="{{ route('features.store', $project->id) }}" novalidate>
            @csrf
            @include('features.fields')
            <x-hb.button type="submit" variant="primary" large block>Crear feature</x-hb.button>
        </form>
    </x-hb.card>
</x-account-page>
