{{-- También sale con lo de otra organización: no dice que exista. --}}
<x-error-page title="No encontramos esta página" message="En esta dirección no hay nada que puedas ver. Comprueba que está bien escrita.">
    <p><x-hb.button variant="primary" large block :href="route('home')">Ir a la portada</x-hb.button></p>
</x-error-page>
