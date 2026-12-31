@props(['title', 'message', 'home' => true])
{{-- La plantilla de las páginas de error. No mira quién ha entrado ni usa la sesión: puede salir porque ha caído la base de datos.
     Con «home» apagado, el logotipo no lleva a ningún sitio. --}}
<x-page :title="$title">
    <div class="page-narrow hb-stack">
        <p><x-hb.logo :href="$home ? route('home') : false" /></p>
        <x-hb.header :title="$title" />
        <x-hb.notice type="error">{{ $message }}</x-hb.notice>
        {{ $slot }}
    </div>
</x-page>
