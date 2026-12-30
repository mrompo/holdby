<x-account-page title="Personas">
    <x-hb.header title="Personas" />

    @if (session('status'))
        <x-hb.notice>{{ session('status') }}</x-hb.notice>
    @endif
    @if (collect($errors->getBags())->contains->isNotEmpty())
        <x-hb.notice type="error">No se ha guardado. Revisa el campo señalado.</x-hb.notice>
    @endif

    <ul class="page-records" aria-label="Personas de la organización">
        @foreach ($people as $person)
            <li data-person="{{ $person->id }}">
                <x-hb.card class="page-record">
                    <h2 class="hb-heading"><a href="{{ route('people.show', $person->id) }}">{{ $person->name }}</a></h2>
                    <p class="hb-muted">{{ $person->email }}</p>
                    <p class="page-badges">
                        @if ($person->administers)<span class="hb-badge hb-badge--accent">Administra</span>@endif
                        @if ($person->deactivated)<span class="hb-badge">Desactivada</span>@endif
                        @if ($person->inactiveSince !== null)<span class="hb-badge hb-badge--today">Sin activar desde el {{ $person->inactiveSince }}</span>@endif
                        @if ($person->linkRevoked)<span class="hb-badge hb-badge--unresolved">Enlace anulado</span>@endif
                    </p>
                    @unless ($person->deactivated)
                        <p>{{ $person->areas === [] ? 'Sin área' : 'Áreas: '.implode(', ', $person->areas) }}</p>
                    @endunless
                    @if ($person->lastLink !== null)
                        <p class="hb-muted">{{ $person->lastLink }}</p>
                    @endif
                </x-hb.card>
            </li>
        @endforeach
    </ul>

    @if (count($people) === 1)
        <x-hb.empty-state>De momento solo estás tú. Añade a tu gente con el formulario de abajo.</x-hb.empty-state>
    @endif

    <x-hb.card aria-labelledby="create-title">
        <h2 class="hb-heading" id="create-title">Nueva persona</h2>
        <form class="page-form" method="post" action="{{ route('people.store') }}" novalidate>
            @csrf
            <x-hb.field name="name" label="Nombre" autocomplete="off"
                :value="is_string(old('name')) ? old('name') : null"
                :error="$errors->getBag('create')->first('name')"
                :autofocus="$errors->getBag('create')->has('name')" />
            <x-hb.field name="email" type="email" label="Correo" autocomplete="off"
                :value="is_string(old('email')) ? old('email') : null"
                :error="$errors->getBag('create')->first('email')"
                :autofocus="$errors->getBag('create')->has('email') && ! $errors->getBag('create')->has('name')" />
            @if ($areas->isNotEmpty())
                <x-hb.check-group legend="Áreas" name="areas" :options="$areas->pluck('name', 'id')" :checked="$checked"
                    :error="$errors->getBag('create')->first('areas')" />
            @else
                <p class="hb-muted">Todavía no hay áreas. Se pueden crear en <a href="{{ route('areas') }}">Áreas</a> y marcarlas después.</p>
            @endif
            <x-hb.button type="submit" variant="primary" large block>Crear persona</x-hb.button>
        </form>
    </x-hb.card>
</x-account-page>
