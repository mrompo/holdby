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
