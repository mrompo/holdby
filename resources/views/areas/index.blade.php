<x-account-page title="Áreas">
    <x-hb.header title="Áreas" />

    @if (session('status'))
        <x-hb.notice>{{ session('status') }}</x-hb.notice>
    @endif
    @if (collect($errors->getBags())->contains->isNotEmpty())
        <x-hb.notice type="error">No se ha guardado. Revisa el campo señalado.</x-hb.notice>
    @endif

    @forelse ($areas as $area)
        <x-hb.card class="page-record" aria-labelledby="area-{{ $area->id }}">
            <h2 class="hb-heading" id="area-{{ $area->id }}">{{ $area->name }}</h2>
            <p class="hb-muted">{{ $area->people->isEmpty() ? 'Sin nadie todavía.' : $area->people->pluck('name')->join(', ', ' y ') }}</p>

            <x-hb.disclosure :open="$errors->getBag('rename-'.$area->id)->isNotEmpty()">
                <x-slot:label>Cambiar el nombre<span class="hb-sr"> de {{ $area->name }}</span></x-slot>
                <form class="page-form" method="post" action="{{ route('areas.rename', $area->id) }}" novalidate>
                    @csrf
                    <input type="hidden" name="current_name" value="{{ $errors->getBag('rename-'.$area->id)->isNotEmpty() && is_string(old('current_name')) ? old('current_name') : $area->name }}">
                    <x-hb.field name="new_name" :id="'new_name-'.$area->id" label="Nombre"
                        :value="$errors->getBag('rename-'.$area->id)->isNotEmpty() && is_string(old('new_name')) ? old('new_name') : $area->name"
                        :error="$errors->getBag('rename-'.$area->id)->first('new_name')"
                        :autofocus="$errors->getBag('rename-'.$area->id)->isNotEmpty()" />
                    <x-hb.button type="submit">Guardar nombre</x-hb.button>
                </form>
            </x-hb.disclosure>
        </x-hb.card>
    @empty
        <x-hb.empty-state>Todavía no hay áreas. Crea la primera con el formulario de abajo.</x-hb.empty-state>
    @endforelse

    <x-hb.card aria-labelledby="create-title">
        <h2 class="hb-heading" id="create-title">Nueva área</h2>
        <form class="page-form" method="post" action="{{ route('areas.store') }}" novalidate>
            @csrf
            <x-hb.field name="name" label="Nombre del área" autocomplete="off"
                :value="$errors->getBag('create')->isNotEmpty() && is_string(old('name')) ? old('name') : null"
                :error="$errors->getBag('create')->first('name')"
                :autofocus="$errors->getBag('create')->has('name')" />
            <x-hb.button type="submit" variant="primary" large block>Crear área</x-hb.button>
        </form>
    </x-hb.card>
</x-account-page>
