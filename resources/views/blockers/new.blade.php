<x-account-page title="Crear un bloqueo">
    <x-hb.header title="Crear un bloqueo" :subtitle="$project->name" />

    <p><x-hb.button icon="back" :href="route('projects.show', $project->id)">Volver al proyecto</x-hb.button></p>

    <noscript><x-hb.notice type="error">Este formulario necesita JavaScript. Actívalo en tu navegador y vuelve a abrir la página.</x-hb.notice></noscript>

    <livewire:blocker-form :project-id="$project->id" />

    <script src="{{ \App\Http\AssetUrl::for('js/blocker-form.js') }}" defer></script>
</x-account-page>
