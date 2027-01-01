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
                @foreach ($since as $entry)
                    <li>
                        {{ $entry->what }} <span class="hb-muted">el {{ $entry->when }}</span>
                        @includeWhen($entry->changes !== [], 'blockers.changes', ['changes' => $entry->changes])
                    </li>
                @endforeach
                @foreach ($renames as $rename)
                    <li>
                        La feature tiene otro nombre
                        @include('blockers.changes', ['changes' => [['label' => 'Feature', ...$rename, 'unseen' => false]]])
                    </li>
                @endforeach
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
                    <x-hb.select name="areaId" label="Área que puede responder" empty="Elige un área" :options="$areas" wire:model.live="areaId"
                        :hint="$blocker->suggestedArea === null ? null : 'Sugerencia: '.$blocker->suggestedArea->name.'. Puedes elegir otra.'"
                        :error="$errors->first('areaId')" />
                    <x-hb.select name="personId" label="Persona" :empty="$areaId === '' ? 'Elige antes el área' : 'Elige a una persona'" :options="$choices->people" :unavailable="$choices->unavailable" wire:model="personId" wire:key="person-{{ $areaId }}"
                        :hint="match (true) {
                            $areaId !== '' && $choices->people === [] => 'No hay nadie en esta área. Elige otra, o pide a quien administra la organización que añada a alguien.',
                            $choices->unavailable !== [] => 'Para elegir a alguien «Sin activar», pide a quien administra la organización que le dé un enlace.',
                            default => null,
                        }"
                        :error="$errors->first('personId')" />
                    <x-hb.field name="summary" label="Resumen para toda la organización" autocomplete="off" wire:model="summary"
                        hint="En una frase que se entienda fuera del equipo, sin contraseñas, claves ni datos personales. Hasta {{ \App\Domain\Blockers\Approval::SUMMARY_MAX_LENGTH }} caracteres." :error="$errors->first('summary')" />
                    <x-hb.field name="deadline" type="date" label="Fecha límite" wire:model="deadline"
                        :hint="match (true) {
                            $blocker->suggested_deadline === null => null,
                            $suggestedTooLate => 'La fecha sugerida, '.\App\Http\LocalTime::day($blocker->suggested_deadline).', ya ha pasado.',
                            default => 'Sugerencia: '.\App\Http\LocalTime::day($blocker->suggested_deadline).'. Puedes poner otra.',
                        }"
                        :error="$errors->first('deadline')" />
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
