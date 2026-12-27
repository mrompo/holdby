@props(['href', 'icon', 'current' => false])
<a {{ $attributes->class('hb-tabbar__link') }} href="{{ $href }}" @if ($current) aria-current="page" @endif><x-hb.icon :name="$icon" />{{ $slot }}</a>
