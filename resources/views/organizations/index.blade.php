<x-account-page title="Organizaciones">
    <x-hb.header title="Organizaciones" />

    @if (collect($errors->getBags())->contains->isNotEmpty())
        <x-hb.notice type="error">No se ha guardado. Revisa el campo señalado.</x-hb.notice>
    @endif

    @forelse ($organizations as $organization)
        <x-hb.card class="page-organization" aria-labelledby="organization-{{ $organization->id }}">
            <h2 class="hb-heading" id="organization-{{ $organization->id }}">{{ $organization->name }}</h2>

            <ul class="page-people" aria-label="Quién administra {{ $organization->name }}">
                @foreach ($organization->administrators as $person)
                    <li>
                        <p><strong>{{ $person->name }}</strong> @if ($person->activated_at === null)<span class="hb-badge">Sin activar</span>@endif</p>
                        <p class="hb-muted">{{ $person->email }}</p>

                        <form method="post" action="{{ route('organizations.admins.link', [$organization->id, $person->id]) }}">
                            @csrf
                            <x-hb.button type="submit">Regenerar enlace<span class="hb-sr"> de {{ $person->name }}</span></x-hb.button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </x-hb.card>
    @empty
        <x-hb.empty-state>Todavía no hay organizaciones. Crea la primera con el formulario de abajo.</x-hb.empty-state>
    @endforelse

    <x-hb.card aria-labelledby="create-title">
        <h2 class="hb-heading" id="create-title">Nueva organización</h2>
        <form class="page-form" method="post" action="{{ route('organizations.store') }}" novalidate>
            @csrf
            <x-hb.field name="organization_name" label="Nombre de la organización" autocomplete="off"
                :value="is_string(old('organization_name')) ? old('organization_name') : null"
                :error="$errors->getBag('create')->first('organization_name')"
                :autofocus="$errors->getBag('create')->has('organization_name')" />
            <x-hb.field name="admin_name" label="Nombre de quien la administrará" autocomplete="off"
                :value="is_string(old('admin_name')) ? old('admin_name') : null"
                :error="$errors->getBag('create')->first('admin_name')"
                :autofocus="$errors->getBag('create')->has('admin_name') && ! $errors->getBag('create')->has('organization_name')" />
            <x-hb.field name="admin_email" type="email" label="Su correo" autocomplete="off"
                :value="is_string(old('admin_email')) ? old('admin_email') : null"
                :error="$errors->getBag('create')->first('admin_email')"
                :autofocus="$errors->getBag('create')->has('admin_email') && ! $errors->getBag('create')->hasAny(['organization_name', 'admin_name'])" />
            <x-hb.button type="submit" variant="primary" large block>Crear organización</x-hb.button>
        </form>
    </x-hb.card>
</x-account-page>
