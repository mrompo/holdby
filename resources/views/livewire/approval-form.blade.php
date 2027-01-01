{{-- Solo llamadas sencillas en «wire:», y ningún guion ni estilo escrito aquí: así vale con una política de contenido estricta.
     El formulario para aprobar un bloqueo (RF-06). Tras un 409, blocker-form.js pide «showChanges» y el foco va a lo que ha cambiado. --}}
<div class="page-steps" data-blocker-form data-shows-changes>
    {{-- Lo que no sale bien al hablar con el servidor lo escribe blocker-form.js, en español y sin perder lo elegido. --}}
    <div role="alert" tabindex="-1" data-form-failure data-login="{{ route('login') }}" wire:ignore></div>

    @if ($closed !== null || $since !== [] || $renames !== [])
        <x-hb.card class="page-record" aria-labelledby="changes-title" wire:key="changes">
            <h2 class="hb-heading" id="changes-title" tabindex="-1">{{ $closed ?? 'No se ha aprobado: ha cambiado mientras lo mirabas' }}</h2>
            @if ($closed === null)
                <p>{{ $updated ? 'Lee qué ha cambiado. Lo que habías elegido sigue abajo, y lo que no habías tocado se ha puesto al día. Si te vale, vuelve a aprobarlo.' : 'Lee qué ha cambiado. Lo que habías elegido sigue abajo: si te vale, vuelve a aprobarlo.' }}</p>
            @endif
            <ol class="page-history">
                @include('blockers.since', ['entries' => $since])
                @include('blockers.renames')
            </ol>
            @if ($closed !== null)
                <p><x-hb.button variant="primary" :href="route('blockers.show', $blocker->id)">Ver el bloqueo</x-hb.button></p>
            @endif
        </x-hb.card>
    @endif

    @if ($closed === null && $errors->isNotEmpty())
        <x-hb.notice type="error" wire:key="errors">No se ha aprobado. Revisa lo señalado.</x-hb.notice>
    @endif

    @if ($closed === null)
        <x-hb.card class="page-record" aria-labelledby="content-title" wire:key="content">
            <h2 class="hb-heading" id="content-title">{{ $blocker->stopped }}</h2>
            @include('blockers.content')
        </x-hb.card>

        <x-hb.card aria-labelledby="approve-title" wire:key="form">
            <form method="post" autocomplete="off" wire:submit="submit" novalidate>
                @csrf
                {{-- Hasta que Livewire está listo no recoge nada, y el navegador enviaría el formulario por su cuenta. Lo activa blocker-form.js.
                     Mientras llega lo que ha cambiado tampoco: lo que se escribiera se perdería al ponerse al día los campos. --}}
                <fieldset class="page-form" @disabled($loading) wire:loading.attr="disabled" wire:target="showChanges">
                    @if ($loading)
                        <p data-form-loading>El formulario se está cargando. Si tarda mucho, vuelve a cargar la página.</p>
                    @endif
                    <h2 class="hb-heading" id="approve-title">A quién se pregunta</h2>
                    @include('blockers.approval-fields', ['suggestedArea' => $blocker->suggestedArea?->name, 'suggestedDay' => $blocker->suggested_deadline])
                    <p>Al aprobarlo queda esperando a esa persona. HoldBy todavía no avisa a nadie: díselo tú.</p>
                    {{-- Mientras se envía, Livewire ya desactiva los botones del formulario: repetirlo aquí los dejaría así tras un fallo. --}}
                    <div class="page-actions">
                        <x-hb.button type="submit" variant="primary" large>
                            <span wire:loading.remove wire:target="submit">Aprobar</span>
                            <span wire:loading wire:target="submit">Aprobando…</span>
                        </x-hb.button>
                    </div>
                </fieldset>
            </form>
        </x-hb.card>
    @endif
</div>
