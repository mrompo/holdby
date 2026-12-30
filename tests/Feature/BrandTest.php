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
