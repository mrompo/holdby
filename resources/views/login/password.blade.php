{{-- Sin JavaScript y sin la validación del navegador: los errores los da siempre el servidor. --}}
<form class="page-form" method="post" action="{{ route('login.submit', 'password') }}" novalidate>
    @csrf
    <x-hb.field name="email" type="email" label="Correo" :value="$email" :error="$errors->first('email')"
        autocomplete="username" :autofocus="$errors->has('email')" />
    <x-hb.field name="password" type="password" label="Contraseña" :error="$errors->first('password')"
        autocomplete="current-password" :autofocus="$errors->has('password') && ! $errors->has('email')" />
    <x-hb.button type="submit" variant="primary" large block>Entrar</x-hb.button>
    <p class="page-hint">Si has olvidado tu contraseña o no la tienes, pide un enlace a quien administra tu organización.</p>
</form>
