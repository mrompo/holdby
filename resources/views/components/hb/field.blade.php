@props(['name', 'id' => null, 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'error' => null])
<div class="hb-field">
    <label class="hb-field__label" for="{{ $id ?? $name }}">{{ $label }}</label>
    <input {{ $attributes->except(['aria-describedby', 'aria-invalid'])->class('hb-input')->merge(array_filter([
        'id' => $id ?? $name,
        'name' => $name,
        'type' => $type,
        'value' => strtolower($type) === 'password' ? null : $value,
        'aria-invalid' => filled($error) ? 'true' : $attributes->get('aria-invalid'),
        'aria-describedby' => implode(' ', array_filter([
            $attributes->get('aria-describedby'),
            filled($hint) ? ($id ?? $name).'-hint' : null,
            filled($error) ? ($id ?? $name).'-error' : null,
        ], filled(...))),
    ], filled(...))) }}>
    @if (filled($hint))
        <p class="hb-field__hint" id="{{ $id ?? $name }}-hint">{{ $hint }}</p>
    @endif
    @if (filled($error))
        <p class="hb-field__error" id="{{ $id ?? $name }}-error">{{ $error }}</p>
    @endif
</div>
