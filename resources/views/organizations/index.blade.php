<x-account-page title="Organizaciones">
    <x-hb.header title="Organizaciones" />

    @if (session('status'))
        <x-hb.notice>{{ session('status') }}</x-hb.notice>
    @endif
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

                        @if ($person->id === $organization->first_admin_id && $person->first_activated_at === null)
                            <x-hb.disclosure :open="$errors->getBag('email-'.$person->id)->isNotEmpty()">
                                <x-slot:label>Corregir su correo<span class="hb-sr">, el de {{ $person->name }}</span></x-slot>
                                <form class="page-form" method="post" action="{{ route('organizations.admins.email', [$organization->id, $person->id]) }}" novalidate>
                                    @csrf
                                    <input type="hidden" name="current_email" value="{{ $person->email }}">
                                    <x-hb.field name="email" :id="'email-'.$person->id" type="email" label="Correo correcto"
                                        :value="$errors->getBag('email-'.$person->id)->isNotEmpty() && is_string(old('email')) ? old('email') : $person->email"
                                        :error="$errors->getBag('email-'.$person->id)->first('email')"
                                        hint="Recibirás un enlace nuevo y el anterior dejará de valer."
                                        :autofocus="$errors->getBag('email-'.$person->id)->isNotEmpty()" />
                                    <x-hb.button type="submit">Guardar correo</x-hb.button>
                                </form>
                            </x-hb.disclosure>
                        @elseif ($errors->getBag('email-'.$person->id)->isNotEmpty())
                            {{-- La activó mientras se corregía: ya no hay formulario donde decirlo. --}}
                            <x-hb.notice type="error">{{ $errors->getBag('email-'.$person->id)->first('email') }}</x-hb.notice>
                        @endif
                    </li>
                @endforeach
            </ul>

            <x-hb.disclosure :open="$errors->getBag('rename-'.$organization->id)->isNotEmpty()">
                <x-slot:label>Cambiar el nombre<span class="hb-sr"> de {{ $organization->name }}</span></x-slot>
                <form class="page-form" method="post" action="{{ route('organizations.rename', $organization->id) }}" novalidate>
                    @csrf
                    <input type="hidden" name="current_name" value="{{ $organization->name }}">
                    <x-hb.field name="new_name" :id="'new_name-'.$organization->id" label="Nombre"
                        :value="$errors->getBag('rename-'.$organization->id)->isNotEmpty() && is_string(old('new_name')) ? old('new_name') : $organization->name"
                        :error="$errors->getBag('rename-'.$organization->id)->first('new_name')"
                        :autofocus="$errors->getBag('rename-'.$organization->id)->isNotEmpty()" />
                    <x-hb.button type="submit">Guardar nombre</x-hb.button>
                </form>
            </x-hb.disclosure>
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
