@props(['variant' => null])
<span {{ $attributes->class(['hb-badge', "hb-badge--{$variant}" => filled($variant)]) }}>{{ $slot }}</span>
