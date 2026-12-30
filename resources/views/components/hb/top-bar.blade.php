@props(['context' => null])
<div {{ $attributes->class('hb-topbar hb-glass') }}>
    <x-hb.logo />
    <span class="hb-row__end">{{ $context }}</span>
    {{ $slot }}
</div>
