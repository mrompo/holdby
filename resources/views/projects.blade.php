<x-account-page title="Mis proyectos">
    <x-hb.header title="Mis proyectos" />
    @if (session('status'))
        <x-hb.notice>{{ session('status') }}</x-hb.notice>
    @endif
    <x-hb.empty-state>Todavía no estás en ningún proyecto. Cuando te añadan a uno, aparecerá aquí.</x-hb.empty-state>
</x-account-page>
