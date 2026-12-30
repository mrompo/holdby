@props(['icon'])
{{-- El círculo de color que encabeza una fila. --}}
<span {{ $attributes->class('hb-status') }}><x-hb.icon :name="$icon" /></span>
