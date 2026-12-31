@props(['legend', 'options', 'checked' => [], 'name', 'hint' => null, 'error' => null, 'hideLegend' => false, 'autofocus' => false])
{{-- Varias casillas de la misma pregunta. «options» es texto por valor, y «checked», los valores marcados. «autofocus» lleva el foco a la primera. --}}
<fieldset {{ $attributes->class('page-checks') }} @if (filled($hint) || filled($error)) aria-describedby="{{ implode(' ', array_filter([filled($hint) ? $name.'-hint' : null, filled($error) ? $name.'-error' : null])) }}" @endif>
    <legend @class([$hideLegend ? 'hb-sr' : 'hb-field__label'])>{{ $legend }}</legend>
    @if (filled($hint))
        <p class="hb-field__hint" id="{{ $name }}-hint">{{ $hint }}</p>
    @endif
    @foreach ($options as $value => $label)
        <label class="hb-check">
            <input type="checkbox" name="{{ $name }}[]" value="{{ $value }}" @checked(in_array((string) $value, array_map(strval(...), array_filter($checked, is_scalar(...))), true)) @if (filled($error)) aria-invalid="true" @endif @if ($autofocus && $loop->first) autofocus @endif>
            <span>{{ $label }}</span>
        </label>
    @endforeach
    @if (filled($error))
        <p class="hb-field__error" id="{{ $name }}-error">{{ $error }}</p>
    @endif
</fieldset>
