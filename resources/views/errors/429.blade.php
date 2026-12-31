<x-error-page title="Demasiados intentos" message="Has hecho muchas peticiones en poco tiempo. Espera un poco y vuelve a intentarlo.">
    <p><x-hb.button variant="primary" large block :href="route('home')">Ir a la portada</x-hb.button></p>
</x-error-page>
