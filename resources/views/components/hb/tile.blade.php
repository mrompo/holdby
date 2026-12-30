@props(['title', 'area', 'wait' => null])
{{-- Una tarjeta del tablero. Lo que va antes del título (una insignia) entra por «before», y cuánto espera o
     cómo acabó, por «wait». --}}
<article {{ $attributes->class('hb-tile') }}>
    {{ $before ?? '' }}
    <h4 class="hb-tile__title">{{ $title }}</h4>
    <p class="hb-tile__meta">{{ $area }}</p>
    @if ($wait !== null)
        <p {{ ($wait->attributes ?? new \Illuminate\View\ComponentAttributeBag)->class('hb-tile__wait') }}>{{ $wait }}</p>
    @endif
</article>
