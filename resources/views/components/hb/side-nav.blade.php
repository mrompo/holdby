@props(['user', 'label' => 'Principal'])
{{-- Solo con cuenta: sus contadores dicen cuántos bloqueos hay por aprobar. --}}
<nav {{ $attributes->class('hb-sidenav hb-glass') }} aria-label="{{ $label }}">
    <p class="hb-brand">HoldBy</p>
    {{ $slot }}
    <p class="hb-sidenav__user"><x-hb.icon name="person" />{{ $user }}</p>
</nav>
