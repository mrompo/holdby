<?php

// Las protecciones del navegador puestas de verdad (RNF-16). Las demás pruebas de navegador se las saltan, porque
// Pest abre las páginas sin aplicar la política de contenido.

require_once __DIR__.'/../SignsIn.php';

const PROTECTED_BROWSER = ['bypassCSP' => false];

/** Lo que ha bloqueado el navegador en esta página, también antes de preguntarlo. */
const BLOCKED = <<<'JS'
    async () => {
        const blocked = [];
        const observer = new ReportingObserver(
            (reports) => reports.forEach(({ body }) => blocked.push(`${body.effectiveDirective}: ${body.blockedURL}`)),
            { types: ['csp-violation'], buffered: true },
        );
        observer.observe();
        await new Promise((resolve) => setTimeout(resolve, 100));
        observer.takeRecords().forEach(({ body }) => blocked.push(`${body.effectiveDirective}: ${body.blockedURL}`));

        return blocked.join(' | ');
    }
    JS;

test('RNF-16: las pantallas funcionan con las protecciones puestas', function () {
    $page = visit('/', PROTECTED_BROWSER);
    $page->click('Las dos tarjetas habituales')->click('[data-demo-send]')->assertSee('En marcha.');
    $page->assertScript(BLOCKED, '')->assertNoJavaScriptErrors();

    [, $admin] = orgAdmin();
    $this->actingAs($admin);
    $page = visit('/personas', PROTECTED_BROWSER);
    $page->fill('name', 'Nico Ejemplo')->fill('email', 'nico@tienda.example')->press('Crear persona')
        ->assertSee('Persona creada')->click('Copiar enlace')->assertSeeIn('[role=status]:not(:empty)', 'opi');
    $page->assertScript(BLOCKED, '')->assertNoJavaScriptErrors();
    // Los estilos y los dibujos también han llegado.
    $page->assertScript('getComputedStyle(document.querySelector(".hb-button--primary")).backgroundColor !== "rgba(0, 0, 0, 0)"');
});

test('RNF-16: el navegador bloquea lo que no es de HoldBy', function () {
    $page = visit('/entrar', PROTECTED_BROWSER);

    $page->script(<<<'JS'
        () => {
            const inline = document.createElement('script');
            inline.textContent = 'window.injected = true';
            const foreign = document.createElement('img');
            foreign.src = 'https://otra.example/rastro.png';
            document.body.append(inline, foreign);
            document.body.insertAdjacentHTML('beforeend', '<p id="styled" style="color: rgb(1, 2, 3)">Texto</p>');
        }
        JS);

    $page->assertScript('window.injected === undefined && getComputedStyle(document.querySelector("#styled")).color !== "rgb(1, 2, 3)"');
    $blocked = $page->script(BLOCKED);
    expect($blocked)->toContain('script-src-elem: inline')->toContain('img-src: https://otra.example')->toContain('style-src-attr: inline');
});
