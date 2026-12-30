@props(['title', 'count'])
{{-- Una columna del tablero, con cuántas tarjetas lleva. --}}
<section {{ $attributes->class('hb-board__column') }}>
    <h3 class="hb-board__title"><span>{{ $title }}</span><span>{{ $count }}</span></h3>
    {{ $slot }}
</section>
