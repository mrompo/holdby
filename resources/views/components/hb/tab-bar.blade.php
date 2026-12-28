@props(['label' => 'Principal'])
<nav {{ $attributes->class('hb-tabbar hb-glass') }} aria-label="{{ $label }}">{{ $slot }}</nav>
