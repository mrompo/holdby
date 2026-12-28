@props(['context' => null])
<div {{ $attributes->class('hb-topbar hb-glass') }}>
    <span class="hb-brand">HoldBy</span>
    <span class="hb-row__end">{{ $context }}</span>
    {{ $slot }}
</div>
