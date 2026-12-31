<x-account-page title="Corregir un bloqueo">
    <x-hb.header title="Corregir un bloqueo" :subtitle="$blocker->project->name" />

    <p><x-hb.button icon="back" :href="route('blockers.show', $blocker->id)">Volver al bloqueo</x-hb.button></p>

    <noscript><x-hb.notice type="error">Este formulario necesita JavaScript. Actívalo en tu navegador y vuelve a abrir la página.</x-hb.notice></noscript>

    <livewire:blocker-form :project-id="$blocker->project_id" :blocker-id="$blocker->id" />

    <script src="{{ \App\Http\AssetUrl::for('js/blocker-form.js') }}" defer></script>
</x-account-page>
