{{-- El formulario se envió con una sesión que ya no vale. --}}
@if (request()->routeIs('activation.submit'))
    <x-error-page title="La página ha caducado" message="No se ha hecho lo que pedías. Vuelve a abrir tu enlace." />
@else
    <x-error-page title="La página ha caducado" message="No se ha hecho lo que pedías. Ve a la entrada y vuelve a intentarlo.">
        <p><x-hb.button variant="primary" large block :href="route('login')">Ir a la entrada</x-hb.button></p>
    </x-error-page>
@endif
