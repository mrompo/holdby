@props(['legend', 'options', 'checked' => [], 'name', 'error' => null, 'hideLegend' => false])
{{-- Varias casillas de la misma pregunta. «options» es texto por valor, y «checked», los valores marcados. --}}
<fieldset {{ $attributes->class('page-checks') }} @if (filled($error)) aria-describedby="{{ $name }}-error" @endif>
    <legend @class([$hideLegend ? 'hb-sr' : 'hb-field__label'])>{{ $legend }}</legend>
    @foreach ($options as $value => $label)
        <label class="hb-check">
            <input type="checkbox" name="{{ $name }}[]" value="{{ $value }}" @checked(in_array((string) $value, array_map(strval(...), array_filter($checked, is_scalar(...))), true)) @if (filled($error)) aria-invalid="true" @endif>
            <span>{{ $label }}</span>
        </label>
    @endforeach
    @if (filled($error))
        <p class="hb-field__error" id="{{ $name }}-error">{{ $error }}</p>
    @endif
</fieldset>
