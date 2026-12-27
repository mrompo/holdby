@props(['href', 'icon', 'count' => null, 'current' => false])
{{-- El último «span» se alinea a la derecha: va siempre, aunque no haya contador. --}}
<a {{ $attributes->class('hb-sidenav__link') }} href="{{ $href }}" @if ($current) aria-current="page" @endif><x-hb.icon :name="$icon" /><span>{{ $slot }}</span><span>{{ $count }}</span></a>
