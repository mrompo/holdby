{{-- A quién se pregunta, qué se cuenta a la organización y hasta cuándo: los campos de ChoosesAssignee (RF-06). --}}
<x-hb.select name="areaId" label="Área que puede responder" empty="Elige un área" :options="$areas" wire:model.live="areaId"
    :hint="$suggestedArea === null ? null : 'Sugerencia: '.$suggestedArea.'. Puedes elegir otra.'"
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
        $suggestedDay === null => null,
        $suggestedTooLate => 'La fecha sugerida, '.\App\Http\LocalTime::day($suggestedDay).', ya ha pasado.',
        default => 'Sugerencia: '.\App\Http\LocalTime::day($suggestedDay).'. Puedes poner otra.',
    }"
    :error="$errors->first('deadline')" />
