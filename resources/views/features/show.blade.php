<x-account-page title="Corregir la feature">
    <x-hb.header class="page-header-short" title="Corregir la feature" :subtitle="$feature->name" />

    <p><x-hb.button icon="back" :href="route('projects.show', $feature->project_id)">Volver al proyecto</x-hb.button></p>

    @if ($errors->isNotEmpty())
        <x-hb.notice type="error">No se ha guardado. Revisa el campo señalado.</x-hb.notice>
    @endif
    @if ($changed)
        <x-hb.notice type="error">Otra persona ha cambiado esta feature mientras lo hacías. No se ha guardado nada.</x-hb.notice>
        <x-hb.card class="page-record" aria-labelledby="now-title">
            <h2 class="hb-heading" id="now-title">Así está ahora</h2>
            <x-hb.facts>
                <div><dt>Nombre</dt><dd>{{ $feature->name }}</dd></div>
                <div><dt>Fecha objetivo</dt><dd>{{ $feature->target_date === null ? 'Sin fecha' : \App\Http\LocalTime::day($feature->target_date) }}</dd></div>
                <div><dt>Enlace</dt><dd>{{ $feature->task_url ?? 'Sin enlace' }}</dd></div>
            </x-hb.facts>
            <p>Abajo tienes lo que habías escrito. Revísalo y vuelve a guardar.</p>
        </x-hb.card>
    @endif

    <x-hb.card aria-labelledby="edit-title">
        <h2 class="hb-heading" id="edit-title">Sus datos</h2>
        <form class="page-form" method="post" action="{{ route('features.update', $feature->id) }}" novalidate>
            @csrf
            <input type="hidden" name="current_name" value="{{ $seen->name }}">
            <input type="hidden" name="current_target_date" value="{{ $seen->targetDate }}">
            <input type="hidden" name="current_task_url" value="{{ $seen->taskUrl }}">
            @include('features.fields')
            <x-hb.button type="submit" variant="primary" large block>Guardar feature</x-hb.button>
        </form>
    </x-hb.card>
</x-account-page>
