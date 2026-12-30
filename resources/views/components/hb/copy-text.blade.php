@props(['id', 'label', 'value', 'action', 'rows' => 2])
{{-- No está en el sistema de diseño: se monta con sus piezas. El botón solo aparece si hay JavaScript. --}}
<div {{ $attributes->class('hb-field page-copy') }} data-copy>
    <label class="hb-field__label" for="{{ $id }}">{{ $label }}</label>
    <textarea class="hb-input" id="{{ $id }}" rows="{{ $rows }}" readonly spellcheck="false" data-copy-source>{{ $value }}</textarea>
    <div class="hb-row">
        <x-hb.button icon="copy" data-copy-button hidden>{{ $action }}</x-hb.button>
        <p role="status" data-copy-status></p>
    </div>
</div>
@once
    <script src="{{ asset('js/copy.js') }}?v={{ config('holdby.version') }}" defer></script>
@endonce
