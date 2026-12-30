<x-account-page title="Ha cambiado mientras tanto">
    <x-hb.header title="Ha cambiado mientras tanto" />
    <x-hb.notice type="error">Otra persona lo ha cambiado mientras lo hacías. No se ha guardado nada.</x-hb.notice>
    <p><x-hb.button variant="primary" large block :href="$back ?? route('organizations')">Ver cómo está ahora</x-hb.button></p>
</x-account-page>
