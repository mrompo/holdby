@props(['name', 'id' => null, 'label', 'options', 'selected' => null, 'empty', 'unavailable' => [], 'hint' => null, 'error' => null])
{{-- Un desplegable. «options» es texto por valor, y «empty», lo que se lee mientras no se elige nada. «unavailable», los valores que se ven y no se pueden elegir. --}}
<div class="hb-field">
    <label class="hb-field__label" for="{{ $id ?? $name }}">{{ $label }}</label>
    <select {{ $attributes->except(['aria-describedby', 'aria-invalid'])->class('hb-input')->merge(array_filter([
        'id' => $id ?? $name,
        'name' => $name,
        'aria-invalid' => filled($error) ? 'true' : null,
        'aria-describedby' => implode(' ', array_filter([
            filled($hint) ? ($id ?? $name).'-hint' : null,
            filled($error) ? ($id ?? $name).'-error' : null,
        ], filled(...))),
    ], filled(...))) }}>
        <option value="">{{ $empty }}</option>
        @foreach ($options as $value => $text)
            <option value="{{ $value }}"{{ in_array($value, $unavailable, true) ? ' disabled' : '' }} @selected((string) $value === (string) $selected)>{{ $text }}</option>
        @endforeach
    </select>
    @if (filled($hint))
        <p class="hb-field__hint" id="{{ $id ?? $name }}-hint">{{ $hint }}</p>
    @endif
    @if (filled($error))
        <p class="hb-field__error" id="{{ $id ?? $name }}-error">{{ $error }}</p>
    @endif
</div>
