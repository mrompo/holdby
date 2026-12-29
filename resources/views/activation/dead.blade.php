<x-page title="El enlace ya no vale">
    <div class="page-narrow hb-stack">
        <x-hb.header title="El enlace ya no vale" />
        <x-hb.notice type="error">Este enlace ya no vale. Pide otro a quien administra tu organización o, si eres tú, a quien te lo envió.</x-hb.notice>
        <p><x-hb.button :href="route('home')" large block>Ir a la portada</x-hb.button></p>
    </div>
</x-page>
