@props(['title', 'description' => null, 'top' => null, 'side' => null, 'tabs' => null])
<!doctype html>
{{-- Las pantallas de la app no se han revisado en oscuro: se quedan en claro. --}}
<html lang="es" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · HoldBy</title>
    @if (filled($description))
        <meta name="description" content="{{ $description }}">
    @endif
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ config('holdby.version') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.svg') }}?v={{ config('holdby.version') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v={{ config('holdby.version') }}">
    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}?v={{ config('holdby.version') }}">
    <link rel="stylesheet" href="{{ asset('css/holdby.css') }}?v={{ config('holdby.version') }}">
    <link rel="stylesheet" href="{{ asset('css/pages.css') }}?v={{ config('holdby.version') }}">
</head>
<body class="hb">
<x-hb.button variant="primary" href="#contenido" class="page-skip">Ir al contenido</x-hb.button>
@if ($top !== null)
    <div class="page-top">{{ $top }}</div>
@endif
@if ($side !== null)
    <div class="page-side">{{ $side }}</div>
@endif
<main id="contenido" tabindex="-1" @class(['page', 'hb-stack', 'page--account' => $side !== null])>
    {{ $slot }}
</main>
@if ($tabs !== null)
    <div class="page-tabs">{{ $tabs }}</div>
@endif
</body>
</html>
