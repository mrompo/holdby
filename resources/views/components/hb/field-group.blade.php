@props(['id', 'label', 'hint' => null, 'error' => null])
{{-- Varios controles que responden a lo mismo, con su nombre, su ayuda y su error. --}}
<div {{ $attributes->class('hb-field-group')->merge(array_filter([
    'id' => $id,
    'role' => 'group',
    'aria-labelledby' => $id.'-label',
    'aria-describedby' => implode(' ', array_filter([
        filled($hint) ? $id.'-hint' : null,
        filled($error) ? $id.'-error' : null,
    ], filled(...))),
], filled(...))) }}>
    <p class="hb-field__label" id="{{ $id }}-label">{{ $label }}</p>
    @if (filled($hint))
        <p class="hb-field__hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
    @if (filled($error))
        <p class="hb-field__error" id="{{ $id }}-error">{{ $error }}</p>
    @endif
    {{ $slot }}
</div>
