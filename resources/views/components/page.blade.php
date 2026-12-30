@props(['title', 'description' => null, 'top' => null, 'side' => null, 'tabs' => null, 'head' => null, 'footer' => null,
    'theme' => 'light', 'bare' => false])
<!doctype html>
{{-- Las pantallas de la app no se han revisado en oscuro: se quedan en claro. Con «theme» vacío, la página sigue el
     modo del equipo. Con «bare», el contenido ocupa todo el ancho y pone su propia separación. --}}
<html lang="es"@if (filled($theme)) data-theme="{{ $theme }}"@endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · HoldBy</title>
    @if (filled($description))
        <meta name="description" content="{{ $description }}">
    @endif
    <link rel="icon" href="{{ \App\Http\AssetUrl::for('favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ \App\Http\AssetUrl::for('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ \App\Http\AssetUrl::for('apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ \App\Http\AssetUrl::for('css/tokens.css') }}">
    <link rel="stylesheet" href="{{ \App\Http\AssetUrl::for('css/holdby.css') }}">
    <link rel="stylesheet" href="{{ \App\Http\AssetUrl::for('css/pages.css') }}">
    {{ $head }}
</head>
<body class="hb">
<x-hb.button variant="primary" href="#contenido" class="page-skip">Ir al contenido</x-hb.button>
@if ($top !== null)
    <div class="page-top">{{ $top }}</div>
@endif
@if ($side !== null)
    <div class="page-side">{{ $side }}</div>
@endif
<main id="contenido" tabindex="-1" @class(['page hb-stack' => ! $bare, 'page--account' => $side !== null])>
    {{ $slot }}
</main>
{{ $footer }}
@if ($tabs !== null)
    <div class="page-tabs">{{ $tabs }}</div>
@endif
</body>
</html>
