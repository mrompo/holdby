<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HoldBy: qué está parado y quién puede desbloquearlo</title>
    <meta name="description" content="Un tablero que enseña a toda la organización qué trabajo está parado y qué área puede desbloquearlo.">
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}?v={{ config('holdby.version') }}">
    <link rel="stylesheet" href="{{ asset('css/holdby.css') }}?v={{ config('holdby.version') }}">
    <link rel="stylesheet" href="{{ asset('css/pages.css') }}?v={{ config('holdby.version') }}">
</head>
<body class="hb">
<main class="page hb-stack">
    <header class="hb-header">
        <h1 class="hb-header__title">HoldBy</h1>
        <p class="hb-header__subtitle">Qué está parado y qué área puede desbloquearlo</p>
        <p class="hb-header__text">Un tablero que entiende cualquier persona de la organización, aunque no use las herramientas del equipo de desarrollo.</p>
    </header>

    <section class="hb-card" aria-labelledby="status-title">
        <h2 class="hb-heading" id="status-title">En construcción</h2>
        <p>Todavía no se pueden crear bloqueos. Esta página se publica desde el primer día para comprobar que cada cambio llega bien.</p>
    </section>

    <section aria-labelledby="example-title">
        <h2 class="hb-group__title" id="example-title">Así se verá un bloqueo</h2>
        <article class="hb-blocker">
            <span class="hb-status hb-status--stopped"><span class="hb-icon hb-icon--pause" aria-hidden="true"></span></span>
            <div class="hb-blocker__body">
                <div class="hb-blocker__main">
                    <span class="hb-badge hb-badge--stopped">Parado</span>
                    <h3 class="hb-blocker__title">Texto legal del recibo</h3>
                    <p>Si no llega, se usa el texto anterior.</p>
                    <p class="hb-blocker__place">Ejemplo inventado: Pago con tarjeta, en App de reservas</p>
                </div>
                <p class="hb-blocker__wait"><strong>Legal</strong> Espera desde hace 4 días</p>
            </div>
        </article>
    </section>

    <p><a class="hb-button hb-button--primary" href="{{ config('holdby.repository_url') }}">Ver el código en GitHub</a></p>
</main>
</body>
</html>
