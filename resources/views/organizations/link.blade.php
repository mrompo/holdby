<x-account-page :title="$title">
    <x-hb.header :title="$title" />

    <x-hb.notice>Copia el enlace ahora y házselo llegar a {{ $person->name }} ({{ $person->email }}). No se volverá a enseñar.</x-hb.notice>

    <x-hb.card>
        <div class="page-form">
            <x-hb.copy-text id="activation-message" label="Mensaje para enviar" action="Copiar mensaje" rows="9" :value="$message->text" />
            <x-hb.copy-text id="activation-link" label="Solo el enlace" action="Copiar enlace" rows="3" :value="$message->url" />
        </div>
    </x-hb.card>

    <p><x-hb.button variant="primary" large block :href="$back ?? route('organizations')">{{ $backLabel ?? 'Volver a organizaciones' }}</x-hb.button></p>
</x-account-page>
