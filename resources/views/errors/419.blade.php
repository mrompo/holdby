{{-- El formulario se envió con una sesión que ya no vale. Laravel la enseñaría en inglés y sin salida. --}}
<x-page title="La página ha caducado">
    <div class="page-narrow hb-stack">
        <x-hb.header title="La página ha caducado" />
        @if (request()->routeIs('activation.submit'))
            <x-hb.notice type="error">No se ha hecho lo que pedías. Vuelve a abrir tu enlace.</x-hb.notice>
        @else
            <x-hb.notice type="error">No se ha hecho lo que pedías. Ve a la entrada y vuelve a intentarlo.</x-hb.notice>
            <p><x-hb.button variant="primary" large block :href="route('login')">Ir a la entrada</x-hb.button></p>
        @endif
    </div>
</x-page>
