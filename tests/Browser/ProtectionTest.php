<?php

// Las protecciones del navegador puestas de verdad (RNF-16). Aquí se mira además que el navegador no avise de nada.

use App\Infrastructure\Blockers\Blocker;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';
require_once __DIR__.'/../Screens.php';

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

    // El formulario de un bloqueo se actualiza sin recargarse. Se recorren todos sus botones, y después se corrige.
    $project = project($admin, $admin);
    feature($project);
    $page = visit("/proyectos/{$project->id}/bloqueos/nuevo", PROTECTED_BROWSER)
        ->press('Crear una feature nueva')->assertSee('Crear y elegir')->press('Cancelar')->assertDontSee('Crear y elegir')
        ->select('#featureId', 'Pago con tarjeta')->fill('#stopped', 'La pantalla')->fill('#consequence', 'Se retrasa')->press('Siguiente')
        ->assertSee('Paso 2 de 3')->fill('#decision', 'Qué')->fill('#context', 'Esto')->click('Eligiendo una opción')->assertSee('Opción 1')
        ->press('Añadir otra opción')->assertSee('Opción 3')->press('Quitar la opción 3')->assertDontSee('Opción 3')
        ->fill('#option-0', 'Sí')->fill('#option-1', 'No')->press('Siguiente')->assertSee('Paso 3 de 3')
        ->press('Cambiar qué está parado')->assertSee('Paso 1 de 3')->press('Siguiente')->assertSee('Paso 2 de 3')->press('Siguiente')->assertSee('Paso 3 de 3');
    $page->assertScript(BLOCKED, '')->press('Enviar')->assertSee('Historial')->assertNoJavaScriptErrors();

    $page = visit('/bloqueos/'.Blocker::query()->sole()->id.'/corregir', PROTECTED_BROWSER)->fill('#stopped', 'El pago')
        ->press('Siguiente')->assertSee('Paso 2 de 3')->press('Siguiente')->assertSee('Paso 3 de 3');
    $page->assertScript(BLOCKED, '')->press('Enviar')->assertSee('La corrección se ha guardado')->assertScript(BLOCKED, '')->assertNoJavaScriptErrors();
    expect(Blocker::query()->sole()->stopped)->toBe('El pago');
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
