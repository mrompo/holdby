@props(['variant' => 'secondary', 'href' => null, 'type' => 'button', 'icon' => null, 'label' => null, 'large' => false, 'block' => false])
{{-- Con «label» solo se ve el icono, y el texto lo lee el lector de pantalla. --}}
<{{ $href === null ? 'button' : 'a' }} {{ $attributes
    ->merge($href === null ? ['type' => $type] : ['href' => $href])
    ->merge($label === null ? [] : ['aria-label' => $label])
    ->class([
        'hb-button',
        match ($variant) {
            'primary' => 'hb-button--primary',
            'secondary' => 'hb-glass',
            'quiet' => 'hb-button--quiet',
            'danger' => 'hb-button--danger',
        },
        'hb-button--large' => $large,
        'hb-button--block' => $block,
        'hb-button--icon' => $label !== null,
    ]) }}>@if ($icon !== null)<x-hb.icon :name="$icon" />@endif{{ $slot }}</{{ $href === null ? 'button' : 'a' }}>
