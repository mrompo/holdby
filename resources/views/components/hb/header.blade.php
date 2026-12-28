@props(['title', 'subtitle' => null, 'text' => null, 'large' => false])
<header {{ $attributes->class(['hb-header', 'hb-header--large' => $large]) }}>
    <h1 class="hb-header__title">{{ $title }}</h1>
    @if (filled($subtitle))
        <p class="hb-header__subtitle">{{ $subtitle }}</p>
    @endif
    @if (filled($text))
        <p class="hb-header__text">{{ $text }}</p>
    @endif
</header>
