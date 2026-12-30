{{-- Laravel la enseñaría en inglés y sin salida. --}}
<x-page title="Sin permiso">
    <div class="page-narrow hb-stack">
        <x-hb.header title="Sin permiso" />
        <x-hb.notice type="error">Tu cuenta no puede ver esta página ni hacer esto.</x-hb.notice>
        <p><x-hb.button variant="primary" large block :href="route('home')">Ir a la portada</x-hb.button></p>
    </div>
</x-page>
