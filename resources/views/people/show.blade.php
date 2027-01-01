<x-account-page :title="$person->name">
    <x-hb.header :title="$person->name" :subtitle="$person->email" />

    <p><x-hb.button icon="back" :href="route('people')">Volver a personas</x-hb.button></p>

    @if (session('status'))
        <x-hb.notice>{{ session('status') }}</x-hb.notice>
    @endif
    @foreach (['account', 'administration'] as $bag)
        @if ($errors->getBag($bag)->isNotEmpty())
            <x-hb.notice type="error">{{ $errors->getBag($bag)->first() }}</x-hb.notice>
        @endif
    @endforeach
    @if ($errors->getBag('details')->isNotEmpty() || $errors->getBag('areas')->isNotEmpty())
        <x-hb.notice type="error">No se ha guardado. Revisa el campo señalado.</x-hb.notice>
    @endif

    <p class="page-badges">
        @if ($person->administers)<x-hb.badge variant="accent">Administra</x-hb.badge>@endif
        @if ($person->deactivated)<x-hb.badge>Desactivada</x-hb.badge>@endif
        @if ($person->inactiveSince !== null)<x-hb.badge variant="today">Sin activar desde el {{ $person->inactiveSince }}</x-hb.badge>@endif
        @if ($person->linkRevoked)<x-hb.badge variant="unresolved">Enlace anulado</x-hb.badge>@endif
    </p>

    @if ($person->deactivated)
        <x-hb.card class="page-record" aria-labelledby="account-title">
            <h2 class="hb-heading" id="account-title">Cuenta desactivada</h2>
            <p>No puede entrar. Para cambiar cualquier cosa, vuelve a activarla: recibirás un enlace para que elija otra contraseña y empezará sin áreas ni proyectos.</p>
            <form method="post" action="{{ route('people.reactivate', $person->id) }}">
                @csrf
                <x-hb.button type="submit" variant="primary">Volver a activar la cuenta</x-hb.button>
            </form>
        </x-hb.card>
    @else
        <x-hb.card class="page-record" aria-labelledby="link-title">
            <h2 class="hb-heading" id="link-title">Enlace</h2>
            <p>{{ $person->lastLink ?? 'Todavía no se le ha dado ningún enlace.' }}</p>
            <p class="hb-muted">Sirve para activar la cuenta o para elegir otra contraseña. El nuevo anula el anterior.</p>
            <form method="post" action="{{ route('people.link', $person->id) }}">
                @csrf
                <x-hb.button type="submit">Regenerar enlace</x-hb.button>
            </form>
        </x-hb.card>

        <x-hb.card aria-labelledby="details-title">
            <h2 class="hb-heading" id="details-title">Nombre y correo</h2>
            <form class="page-form" method="post" action="{{ route('people.update', $person->id) }}" novalidate>
                @csrf
                <input type="hidden" name="current_name" value="{{ $errors->getBag('details')->isNotEmpty() && is_string(old('current_name')) ? old('current_name') : $person->name }}">
                <input type="hidden" name="current_email" value="{{ $errors->getBag('details')->isNotEmpty() && is_string(old('current_email')) ? old('current_email') : $person->email }}">
                <x-hb.field name="name" label="Nombre" autocomplete="off"
                    :value="$errors->getBag('details')->isNotEmpty() && is_string(old('name')) ? old('name') : $person->name"
                    :error="$errors->getBag('details')->first('name')"
                    :autofocus="$errors->getBag('details')->has('name')" />
                <x-hb.field name="email" type="email" label="Correo" autocomplete="off"
                    :value="$errors->getBag('details')->isNotEmpty() && ! $emailFixed && is_string(old('email')) ? old('email') : $person->email"
                    :readonly="$emailFixed"
                    :hint="$emailFixed ? 'Ya ha activado su cuenta: el correo no se puede cambiar.' : 'Si lo cambias, recibirás un enlace nuevo y el anterior dejará de valer.'"
                    :error="$errors->getBag('details')->first('email')"
                    :autofocus="$errors->getBag('details')->has('email') && ! $errors->getBag('details')->has('name')" />
                <x-hb.button type="submit">Guardar datos</x-hb.button>
            </form>
        </x-hb.card>

        <x-hb.card aria-labelledby="areas-title">
            <h2 class="hb-heading" id="areas-title">Áreas</h2>
            @if ($areas->isEmpty())
                <p>Todavía no hay áreas. Créalas en <a href="{{ route('areas') }}">Áreas</a>.</p>
            @else
                <form class="page-form" method="post" action="{{ route('people.areas', $person->id) }}">
                    @csrf
                    <x-hb.check-group :legend="'Áreas en las que está '.$person->name" hide-legend name="areas" :options="$areas->pluck('name', 'id')"
                        :checked="$personAreas" :error="$errors->getBag('areas')->first('areas')" />
                    @foreach ($personAreas as $id)
                        <input type="hidden" name="current_areas[]" value="{{ $id }}">
                    @endforeach
                    <x-hb.button type="submit">Guardar áreas</x-hb.button>
                </form>
            @endif
        </x-hb.card>

        <x-hb.card class="page-record" aria-labelledby="administration-title">
            <h2 class="hb-heading" id="administration-title">Administración</h2>
            <p>{{ $person->administers ? 'Administra la organización: gestiona sus áreas, sus personas y sus proyectos.' : 'No administra la organización.' }}</p>
            <form method="post" action="{{ route('people.administration', $person->id) }}">
                @csrf
                <input type="hidden" name="admin" value="{{ $person->administers ? '0' : '1' }}">
                <x-hb.button type="submit">{{ $person->administers ? 'Quitar la administración' : 'Dar la administración' }}</x-hb.button>
            </form>
        </x-hb.card>

        <x-hb.card class="page-record" aria-labelledby="account-title">
            <h2 class="hb-heading" id="account-title">Cuenta</h2>
            <x-hb.disclosure>
                <x-slot:label>Desactivar la cuenta</x-slot>
                @if ($led->isNotEmpty())
                    <div class="page-form">
                        <p>Todavía no se puede: lidera {{ $led->count() === 1 ? 'un proyecto, que necesita' : 'proyectos, que necesitan' }} antes a otra persona al frente.</p>
                        <ul class="page-records">
                            @foreach ($led as $project)
                                <li><a href="{{ route('projects.manage.show', $project->id) }}">Elegir quién lidera {{ $project->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <div class="page-form">
                        <p>Dejará de entrar al momento, perderá sus áreas, sus proyectos y la administración, y dejarán de valer su enlace y los que haya dado. Su nombre se conserva en lo que hizo.</p>
                        <form method="post" action="{{ route('people.deactivate', $person->id) }}">
                            @csrf
                            <x-hb.button type="submit" variant="danger">Sí, desactivar la cuenta</x-hb.button>
                        </form>
                    </div>
                @endif
            </x-hb.disclosure>
        </x-hb.card>
    @endif

    <x-hb.card class="page-record" aria-labelledby="history-title">
        <h2 class="hb-heading" id="history-title">Registro de enlaces</h2>
        @if ($history === [])
            <p>Todavía no hay nada apuntado.</p>
        @else
            <ol class="page-history">
                @foreach ($history as $entry)
                    <li>{{ $entry['what'] }} <span class="hb-muted">el {{ $entry['when'] }}</span></li>
                @endforeach
            </ol>
        @endif
    </x-hb.card>
</x-account-page>
