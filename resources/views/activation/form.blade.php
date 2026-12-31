<x-page title="Activar tu cuenta">
    <div class="page-narrow hb-stack">
        <x-hb.header title="Activar tu cuenta" />

        @if ($errors->any())
            <x-hb.notice type="error">No se ha guardado la contraseña. Revisa el campo señalado.</x-hb.notice>
        @endif

        <x-hb.card>
            {{-- Sin la validación del navegador: los errores los da siempre el servidor. --}}
            <form class="page-form" method="post" action="{{ route('activation.submit') }}" novalidate>
                @csrf
                <input type="hidden" name="link" value="{{ $secret }}">
                <x-hb.field name="password" type="password" label="Elige tu contraseña" autocomplete="new-password"
                    hint="12 caracteres como mínimo. Una frase larga se recuerda mejor."
                    :error="$errors->first('password')" :autofocus="$errors->has('password')" />
                <x-hb.field name="password_confirmation" type="password" label="Repite la contraseña" autocomplete="new-password"
                    :error="$errors->first('password_confirmation')"
                    :autofocus="$errors->has('password_confirmation') && ! $errors->has('password')" />
                <x-hb.button type="submit" variant="primary" large block>Guardar y entrar</x-hb.button>
            </form>
        </x-hb.card>
    </div>
</x-page>
