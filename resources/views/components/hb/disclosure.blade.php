@props(['open' => false])
{{-- No está en el sistema de diseño: es su botón discreto sobre un desplegable del navegador, que funciona sin JavaScript. --}}
<details {{ $attributes }} @if ($open) open @endif>
    <summary class="hb-button hb-button--quiet">{{ $label }}</summary>
    {{ $slot }}
</details>
