<?php

use Dom\Element;
use Dom\HTMLDocument;

// La marca (RF-47): logotipo, iconos, letra y colores. Lo que se ve a 360 px o en oscuro se revisa además en
// un navegador: aquí se comprueba lo que la página y sus hojas de estilo le piden.

require_once __DIR__.'/../SignsIn.php';

function brandDocument(string $html): HTMLDocument
{
    return HTMLDocument::createFromString($html, LIBXML_NOERROR);
}

/** Cuántas veces lee «HoldBy» un lector de pantalla dentro de un elemento. */
function timesReadHoldBy(Element $element): int
{
    $labels = array_filter(
        iterator_to_array($element->querySelectorAll('[aria-label="HoldBy"]')),
        fn (Element $labelled): bool => $labelled->closest('[aria-hidden="true"]') === null,
    );

    return count($labels) + substr_count($element->textContent, 'HoldBy');
}

function styleSheet(string $name): string
{
    return withoutComments("{$name}.css", (string) file_get_contents(public_path("css/{$name}.css")));
}

test('CA-166: el logotipo está en la barra y en el menú', function () {
    [$organization, $admin] = orgAdmin();

    $withBar = brandDocument((string) $this->actingAs(member($organization, ['email' => 'nico@norte.example']))->get('/proyectos')->getContent());
    $withMenu = brandDocument((string) asPerson($this, $admin)->get('/areas')->getContent());

    foreach ([$withBar->querySelector('.hb-topbar'), $withMenu->querySelector('.hb-sidenav')] as $bar) {
        expect($bar->querySelectorAll('.hb-logo svg'))->toHaveCount(2)
            // El nombre está dibujado: un trazo por letra.
            ->and($bar->querySelectorAll('.hb-logo__name path'))->toHaveCount(6)
            ->and(timesReadHoldBy($bar))->toBe(1);
    }

    // En el ordenador, con menú, el de la barra no se ve ni se lee.
    expect($withMenu->querySelector('.page-top .hb-logo')->classList->contains('hb-brand'))->toBeTrue()
        ->and(styleSheet('pages'))->toContain('body:has(.page-side) .page-top .hb-brand { visibility: hidden; }');
});

test('CA-167: la pestaña del navegador enseña el icono', function (string $uri) {
    $page = brandDocument((string) $this->actingAs(person())->get($uri)->getContent());
    $icons = [];

    foreach ($page->querySelectorAll('head link[rel="icon"], head link[rel="apple-touch-icon"]') as $link) {
        $path = (string) parse_url((string) $link->getAttribute('href'), PHP_URL_PATH);
        $icons[$link->getAttribute('rel').' '.$path] = (string) file_get_contents(public_path($path));
    }

    expect(array_keys($icons))->toBe(['icon /favicon.ico', 'icon /favicon.svg', 'apple-touch-icon /apple-touch-icon.png'])
        ->and($icons['icon /favicon.ico'])->toStartWith("\x00\x00\x01\x00")
        ->and($icons['icon /favicon.svg'])->toContain('<svg')
        ->and($icons['apple-touch-icon /apple-touch-icon.png'])->toStartWith("\x89PNG");
})->with(['/', '/proyectos', '/organizaciones', '/activar/EnlaceQueNoExiste']);

test('CA-168: la marca no pide nada a otros servidores', function (bool $signedIn, string $uri) {
    if ($signedIn) {
        $this->actingAs(person());
    }

    $page = brandDocument((string) $this->get($uri)->assertOk()->getContent());
    $resources = [];

    foreach ($page->querySelectorAll('link[href], script[src], img[src], source[src], use[href]') as $element) {
        $resources[] = (string) ($element->getAttribute('src') ?? $element->getAttribute('href'));
    }

    expect($resources)->not->toBeEmpty();

    foreach ($resources as $resource) {
        expect($resource)->toStartWith(url('/').'/');
    }

    // La letra: dos archivos propios, con su licencia al lado.
    preg_match_all('/url\(\s*["\']?([^"\')]+)/', styleSheet('tokens'), $fonts);

    expect($fonts[1])->toBe(['../fonts/rubik-latin.woff2', '../fonts/rubik-latin-ext.woff2'])
        ->and((string) file_get_contents(public_path('fonts/OFL.txt')))->toContain('SIL OPEN FONT LICENSE')
        // Y es la que se usa.
        ->and(styleSheet('tokens'))->toContain('--font-sans: "Rubik",');

    foreach ($fonts[1] as $font) {
        expect((string) file_get_contents(public_path('css/'.$font)))->toStartWith('wOF2');
    }

    foreach (['tokens', 'holdby', 'pages', 'portada'] as $sheet) {
        preg_match_all('/@import|url\(\s*["\']?(?:https?:)?\/\//i', styleSheet($sheet), $external);

        expect($external[0])->toBe([], $sheet);
    }
})->with([
    'la portada' => [false, '/'],
    'una página con cuenta' => [true, '/proyectos'],
]);

test('RF-47: en la barra del móvil se ve solo la tecla', function () {
    $name = 'Maximiliana Buenaventura Santisteban de la Encarnación';

    $page = brandDocument((string) $this->actingAs(person(['name' => $name]))->get('/proyectos')->getContent());
    $bar = $page->querySelector('.hb-topbar');

    expect(timesReadHoldBy($bar))->toBe(1)
        ->and($bar->querySelector('.hb-logo__key')->getAttribute('aria-hidden'))->toBe('true')
        ->and($bar->querySelector('.hb-logo__name')->getAttribute('aria-label'))->toBe('HoldBy')
        ->and($bar->textContent)->toContain($name, 'Salir');

    // El nombre se quita de la vista sin quitárselo al lector de pantalla: ni «display» ni «visibility».
    preg_match('/@media \(max-width: 759\.98px\) \{.*?\.hb-topbar \.hb-logo__name \{([^}]*)\}/s', styleSheet('pages'), $rule);

    expect($rule[1] ?? '')->toContain('position: absolute', 'clip-path: inset(50%)')
        ->not->toContain('display')
        ->not->toContain('visibility');
});

test('RF-47: el logotipo lleva al inicio de cada persona', function () {
    $logo = fn (string $uri): ?string => brandDocument((string) $this->get($uri)->getContent())
        ->querySelector('.hb-topbar a.hb-logo')?->getAttribute('href');

    // Sin cuenta, a la portada.
    expect($logo('/componentes'))->toBe(route('home'));

    person();
    $landing = (string) signIn($this)->headers->get('Location');

    expect($landing)->toBe(route('projects'))
        ->and($logo($landing))->toBe($landing);

    // Quien administra una organización ve en el ordenador el del menú, y no el de la barra.
    [, $admin] = orgAdmin('Tienda Sur');
    $menu = brandDocument((string) asPerson($this, $admin)->get('/areas')->getContent())->querySelector('.hb-sidenav a.hb-logo');

    expect($menu?->getAttribute('href'))->toBe(route('projects'));

    asPerson($this, holdByAdmin());

    expect($logo('/organizaciones'))->toBe(route('organizations'));
});

test('RF-47: las pantallas de la app siguen en claro', function (bool $signedIn, string $uri) {
    if ($signedIn) {
        $this->actingAs(person());
    }

    $page = brandDocument((string) $this->get($uri)->assertOk()->getContent());

    expect($page->documentElement->getAttribute('data-theme'))->toBe('light');

    // Los colores oscuros del equipo solo entran donde la página no pida claro.
    preg_match_all('/@media \(prefers-color-scheme: dark\)\s*\{\s*([^{]+?)\s*\{/', styleSheet('tokens'), $dark);

    expect($dark[1])->toBe([':root:not([data-theme="light"])'])
        ->and(styleSheet('holdby').styleSheet('pages'))->not->toContain('prefers-color-scheme');
})->with([
    'la entrada' => [false, '/entrar'],
    'una página con cuenta' => [true, '/proyectos'],
]);

test('C14: el catálogo enseña el logotipo y la insignia de resuelto', function () {
    $page = brandDocument((string) $this->get('/componentes')->getContent());

    expect($page->querySelector('.hb-badge--done'))->not->toBeNull()
        ->and($page->querySelector('#brand ~ a.hb-logo'))->not->toBeNull();
});
