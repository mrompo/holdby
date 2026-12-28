@props(['type' => 'success'])
{{-- No está en el sistema de diseño: se monta con sus piezas. --}}
<div {{ $attributes->class('hb-card page-notice') }} role="{{ match ($type) { 'success' => 'status', 'error' => 'alert' } }}">
    <span @class(['hb-status', 'hb-status--done' => $type === 'success', 'hb-status--unresolved' => $type === 'error'])><x-hb.icon :name="$type === 'error' ? 'alert' : 'check'" /></span>
    <p>{{ $slot }}</p>
</div>
