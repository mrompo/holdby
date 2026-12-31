{{-- También sale con lo de otra organización: no dice que exista. Los enlaces de activación de antes llevaban el secreto en
     la dirección, y siguen en los mensajes ya enviados. --}}
@if (request()->is('activar/*'))
    <x-error-page title="El enlace ya no se abre" message="Este enlace es de los antiguos y ya no se abre. Pide otro a quien te lo envió." />
@else
    <x-error-page title="No encontramos esta página" message="En esta dirección no hay nada que puedas ver. Comprueba que está bien escrita.">
        <p><x-hb.button variant="primary" large block :href="route('home')">Ir a la portada</x-hb.button></p>
    </x-error-page>
@endif
