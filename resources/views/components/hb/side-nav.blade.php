@props(['user', 'label' => 'Principal'])
{{-- Solo con cuenta: sus contadores dicen cuántos bloqueos hay por aprobar. --}}
<nav {{ $attributes->class('hb-sidenav hb-glass') }} aria-label="{{ $label }}">
    <x-hb.logo />
    {{ $slot }}
    <p class="hb-sidenav__user"><x-hb.icon name="person" />{{ $user }}</p>
</nav>
