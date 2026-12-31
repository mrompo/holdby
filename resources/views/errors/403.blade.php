{{-- Laravel la enseñaría en inglés y sin salida, como las demás de esta carpeta. --}}
<x-error-page title="Sin permiso" message="Tu cuenta no puede ver esta página ni hacer esto.">
    <p><x-hb.button variant="primary" large block :href="route('home')">Ir a la portada</x-hb.button></p>
</x-error-page>
