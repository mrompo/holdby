@props(['name', 'id' => null, 'label', 'value' => null, 'rows' => 4, 'hint' => null, 'error' => null])
{{-- Un texto de varias líneas. Se etiqueta y avisa igual que un campo. --}}
<div class="hb-field">
    <label class="hb-field__label" for="{{ $id ?? $name }}">{{ $label }}</label>
    <textarea {{ $attributes->except(['aria-describedby', 'aria-invalid'])->class('hb-input')->merge(array_filter([
        'id' => $id ?? $name,
        'name' => $name,
        'rows' => $rows,
        'aria-invalid' => filled($error) ? 'true' : null,
        'aria-describedby' => implode(' ', array_filter([
            filled($hint) ? ($id ?? $name).'-hint' : null,
            filled($error) ? ($id ?? $name).'-error' : null,
        ], filled(...))),
    ], filled(...))) }}>{{ $value }}</textarea>
    @if (filled($hint))
        <p class="hb-field__hint" id="{{ $id ?? $name }}-hint">{{ $hint }}</p>
    @endif
    @if (filled($error))
        <p class="hb-field__error" id="{{ $id ?? $name }}-error">{{ $error }}</p>
    @endif
</div>
