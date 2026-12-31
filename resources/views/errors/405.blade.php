{{-- En mitad de la activación, la dirección de la barra no se puede volver a pedir: el secreto no va en ella. --}}
@if (request()->is('activar/*'))
    <x-error-page title="Esta dirección no se abre así" message="No se ha hecho nada. Vuelve a abrir tu enlace." />
@else
    <x-error-page title="Esta dirección no se abre así" message="No se ha hecho nada. Ve a la portada y vuelve a intentarlo desde allí.">
        <p><x-hb.button variant="primary" large block :href="route('home')">Ir a la portada</x-hb.button></p>
    </x-error-page>
@endif
