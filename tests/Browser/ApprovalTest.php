<?php

// Aprobar un bloqueo en un navegador de verdad: el teclado, el móvil, lo que cambia mientras tanto y los fallos (RF-06).

use App\Domain\Blockers\BlockerStatus;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerEvent;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';
require_once __DIR__.'/../Screens.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$this->organization, $this->admin] = orgAdmin();
    $this->leader = member($this->organization, ['name' => 'Leo']);
    $this->deputy = member($this->organization, ['name' => 'Sara']);
    $this->ana = member($this->organization, ['name' => 'Ana']);
    $this->marta = member($this->organization, ['name' => 'Marta']);
    $this->legal = area($this->organization, 'Legal', $this->marta, member($this->organization, ['name' => 'Nora'], activated: false));
    $this->project = project($this->admin, $this->leader, $this->deputy, [$this->ana]);
    $this->feature = feature($this->project);
    $this->blocker = blocker($this->ana, $this->feature);
    $this->url = "/bloqueos/{$this->blocker->id}/aprobar";
    $this->actingAs($this->leader);
});

/** El formulario abierto, con todo elegido. */
function chosen(object $test, array $screen = PROTECTED_BROWSER): mixed
{
    return visit($test->url, $screen)->select('#areaId', 'Legal')->assertSee('Sin activar')
        ->select('#personId', 'Marta')->fill('#summary', 'No se puede cobrar')->fill('#deadline', '2027-01-11');
}

/** Lo elegido sigue en su campo. */
function expectStillChosen(mixed $page, object $test): mixed
{
    return $page->assertValue('#areaId', (string) $test->legal->id)->assertValue('#personId', (string) $test->marta->id)
        ->assertValue('#summary', 'No se puede cobrar')->assertValue('#deadline', '2027-01-11');
}

test('CA-02: un bloqueo se aprueba solo con el teclado, en un móvil', function () {
    $focus = 'document.activeElement.id';
    $page = visit("/bloqueos/{$this->blocker->id}", NARROW)->assertScript(FITS);
    $approve = 'a[href$="/aprobar"]';
    tabTo($page, $approve)->keys($approve, 'Enter')->assertPathIs($this->url)->assertScript(FITS);

    // Sin elegir nada: dice lo que falta y lleva al primero.
    tabTo($page, 'main button[type=submit]')->keys('main button[type=submit]', 'Enter')
        ->assertSee('Elige el área que puede responder.')->assertSee('Elige a quién se le pregunta.')->assertSee('Pon una fecha límite.')->assertScript($focus, 'areaId')->assertScript(FITS);
    $page->keys('#areaId', 'L')->assertSee('que le dé un enlace.')->assertScript($focus, 'areaId')
        // No se puede elegir, y quien responde no viene marcada.
        ->assertScript('[...document.querySelectorAll("#personId option")].map((option) => `${option.textContent.trim()}: ${option.disabled} ${option.selected}`).join()', 'Elige a una persona: false true,Marta: false false,Nora (Sin activar): true false');
    $page->keys('#areaId', 'Tab')->assertScript($focus, 'personId')->keys('#personId', ['M', 'Tab'])->assertScript($focus, 'summary')->assertValue('#summary', 'La pantalla de pago')
        ->fill('#deadline', '2027-01-11')->assertScript(FITS);
    tabTo($page, 'main button[type=submit]')->keys('main button[type=submit]', 'Enter')
        ->assertSee('El bloqueo está aprobado. HoldBy todavía no avisa a nadie: díselo tú.')->assertSee('A quién se espera')->assertScript(FITS)->assertNoJavaScriptErrors();

    expect([$this->blocker->refresh()->status, $this->blocker->assignee_id])->toBe([BlockerStatus::Waiting, $this->marta->id]);
    visit("/proyectos/{$this->project->id}", NARROW)->assertSee('Esperando a Marta, de Legal')->assertScript(FITS);
});

test('CA-82: si alguien lo corrige mientras tanto, se lee qué ha cambiado, se conserva lo elegido y se puede aprobar', function () {
    $page = chosen($this, NARROW);
    correct($this->ana, $this->blocker, ['context' => 'Una marca ya no se admite.']);
    $this->feature->update(['name' => 'Cobros']);

    $page->press('Aprobar')->assertSee('No se ha aprobado: ha cambiado mientras lo mirabas')->assertScript('document.activeElement.id', 'changes-title')
        ->assertSee('Ana lo corrigió')->assertSee('Una marca ya no se admite.')->assertSee('La feature tiene otro nombre')->assertScript(FITS);
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::PendingApproval);
    expectStillChosen($page, $this)->press('Aprobar')->assertSee('El bloqueo está aprobado.')->assertNoJavaScriptErrors();
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::Waiting);
});

test('CA-82: lo que vino relleno y nadie ha tocado se pone al día, y lo que el líder ha escrito no', function () {
    $design = area($this->organization, 'Diseño', $this->ana);
    correct($this->ana, $this->blocker, ['suggestedAreaId' => $this->legal->id, 'suggestedDeadline' => new DateTimeImmutable('2090-01-11')]);
    $page = visit($this->url, NARROW)->assertValue('#deadline', '2090-01-11')->fill('#summary', 'Lo mío');
    correct($this->ana, $this->blocker, ['stopped' => 'El cobro', 'suggestedAreaId' => $design->id, 'suggestedDeadline' => new DateTimeImmutable('2090-02-15')]);

    $page->press('Aprobar')->assertSee('No se ha aprobado: ha cambiado mientras lo mirabas')
        ->assertValue('#areaId', (string) $design->id)->assertValue('#deadline', '2090-02-15')->assertValue('#summary', 'Lo mío')->assertSee('se ha puesto al día')->assertScript(FITS)
        ->select('#personId', (string) $this->ana->id)->press('Aprobar')->assertSee('El bloqueo está aprobado.')->assertNoJavaScriptErrors();
    expect($this->blocker->refresh()->only(['area_id', 'assignee_id', 'summary']))->toBe(['area_id' => $design->id, 'assignee_id' => $this->ana->id, 'summary' => 'Lo mío']);
});

/** Cambia la respuesta a pedir lo nuevo, que la app hace sola tras el aviso. Las demás peticiones siguen igual. */
function onShowingChanges(mixed $page, string $answer): mixed
{
    $page->script("(() => { const real = window.fetch; const answer = {$answer}; window.fetch = (...request) => String(request[1]?.body).includes('showChanges') ? answer(real, request) : real(...request); })()");

    return $page;
}

test('CA-82: mientras llega lo nuevo no se puede escribir, así que nada de lo escrito se pierde', function () {
    $page = onShowingChanges(chosen($this)->fill('#summary', 'La pantalla de pago'), <<<'JS'
        async (real, request) => {
            await new Promise((done) => setTimeout(done, 100));
            const summary = document.querySelector('#summary');
            summary.focus();
            document.execCommand('insertText', false, ' y más');
            window.meanwhile = [summary.value, ...['areaId', 'personId', 'summary', 'deadline'].map((id) => document.getElementById(id).matches(':disabled'))].join();
            return real(...request);
        }
        JS);
    correct($this->ana, $this->blocker, ['stopped' => 'El cobro']);

    $page->press('Aprobar')->assertSee('No se ha aprobado: ha cambiado mientras lo mirabas')->assertScript('window.meanwhile', 'La pantalla de pago,true,true,true,true')
        ->assertScript('document.activeElement.id', 'changes-title')->assertValue('#summary', 'El cobro')->assertScript('document.querySelector("main form :disabled:not(option)") === null')
        ->fill('#summary', 'Lo mío')->press('Aprobar')->assertSee('El bloqueo está aprobado.')->assertNoJavaScriptErrors();
    expect($this->blocker->refresh()->summary)->toBe('Lo mío');
});

test('CA-82: si lo nuevo no llega, el formulario sigue activo y con lo elegido', function (string $answer, string $message) {
    $page = onShowingChanges(chosen($this), "(real, request) => window.broken === false ? real(...request) : ({$answer})()");
    correct($this->ana, $this->blocker, ['context' => 'Una marca ya no se admite.']);

    $page->press('Aprobar')->assertSee($message)->assertDontSee('No se ha aprobado: ha cambiado')->assertScript('document.querySelector("main form :disabled:not(option)") === null');
    expectStillChosen($page, $this)->script('(() => { window.broken = false; })()');
    $page->press('Aprobar')->assertSee('No se ha aprobado: ha cambiado mientras lo mirabas')->assertSee('Una marca ya no se admite.');
    expectStillChosen($page, $this)->press('Aprobar')->assertSee('El bloqueo está aprobado.');
})->with([
    'sin red' => ['() => Promise.reject(new TypeError("Failed to fetch"))', 'No se ha podido conectar.'],
    'un error del servidor' => ['async () => new Response("", { status: 500 })', 'Algo ha fallado'],
    'un corte a mitad de la respuesta' => ['async () => new Response(new ReadableStream({ start(stream) { stream.enqueue(new TextEncoder().encode("{")); setTimeout(() => stream.error(new TypeError("network error")), 50); } }), { status: 200 })', 'Algo ha fallado'],
]);

test('CA-82: si la sesión se ha cerrado, lo escrito se puede copiar y ningún campo se queda desactivado', function (string $only) {
    $page = chosen($this);
    // Como al llevar a la entrada: el navegador sigue la redirección y acaba en esa página.
    $page->script("(() => { const real = window.fetch; window.fetch = (...request) => String(request[1]?.body).includes('{$only}') ? Promise.resolve(Object.defineProperties(new Response('<html></html>'), { redirected: { value: true }, url: { value: document.querySelector('[data-form-failure]').dataset.login } })) : real(...request); })()");
    correct($this->ana, $this->blocker, ['context' => 'Una marca ya no se admite.']);

    $page->press('Aprobar')->assertSee('Tu sesión se ha cerrado')->assertScript('document.querySelector("main form :is(:disabled, [readonly]):not(option)") === null');
    expectStillChosen($page, $this);
})->with(['al enviar' => 'submit', 'mientras llega lo nuevo' => 'showChanges']);

test('CA-22: quien llega después ve que ya está aprobado', function () {
    $page = chosen($this);
    approve($this->deputy, $this->blocker, newApproval($this->legal, $this->marta));

    $page->press('Aprobar')->assertSee('Está «Esperando» y ya no se puede aprobar.')->assertSee('y quedó esperando a Marta, de Legal')->assertMissing('#deadline')
        ->click('Ver el bloqueo')->assertPathIs("/bloqueos/{$this->blocker->id}");
});

test('RNF-10: un fallo al aprobar no deja nada a medias', function () {
    $log = tempnam(sys_get_temp_dir(), 'registro');
    config(['app.debug' => false, 'logging.default' => 'single', 'logging.channels.single.path' => $log]);
    $page = chosen($this);
    $before = everythingBlocked();
    // Un fallo que cita lo que se ha escrito y a quién se pregunta.
    BlockerEvent::creating(fn () => throw new RuntimeException("Se ha roto algo por dentro: «No se puede cobrar», {$this->marta->email}"));

    try {
        $page->press('Aprobar')->assertSee('Algo ha fallado')->assertSee('vuelve a intentarlo.')->assertDontSee('Se ha roto algo por dentro');
    } finally {
        BlockerEvent::flushEventListeners();
    }

    expect(everythingBlocked())->toEqual($before)->and((string) file_get_contents($log))->toContain('Se ha roto algo por dentro')->not->toContain('No se puede cobrar')->not->toContain($this->marta->email);
    unlink($log);
    expectStillChosen($page, $this)->press('Aprobar')->assertSee('El bloqueo está aprobado.');
});

test('RF-06: pulsar «Aprobar» dos veces seguidas aprueba una sola vez', function () {
    $page = chosen($this);
    $page->script('(() => { const send = document.querySelector("main button[type=submit]"); send.click(); send.click(); })()');
    $page->assertSee('El bloqueo está aprobado.');

    expect(BlockerEvent::query()->count())->toBe(2);
});

test('RF-06: con nombres y textos larguísimos nada se sale en un móvil', function () {
    $long = str_repeat('Larguísimo', 12);
    $this->legal->update(['name' => mb_substr($long, 0, 100)]);
    $this->marta->update(['name' => mb_substr($long, 0, 100)]);
    correct($this->ana, $this->blocker, ['stopped' => mb_substr($long, 0, 120), 'context' => str_repeat($long, 10), 'suggestedAreaId' => $this->legal->id, 'suggestedDeadline' => new DateTimeImmutable('2027-01-11')]);
    $page = visit($this->url, NARROW)->assertScript(FITS)->select('#personId', (string) $this->marta->id)->fill('#summary', str_repeat('a', 200))->assertScript(FITS)
        ->press('Aprobar')->assertSee('El bloqueo está aprobado.')->assertScript(FITS);

    visit("/proyectos/{$this->project->id}", NARROW)->assertSee('Los demás')->assertScript(FITS)->assertNoJavaScriptErrors();
});

test('T4: un bloqueo se devuelve solo con el teclado, en un móvil', function () {
    $page = visit("/bloqueos/{$this->blocker->id}", NARROW);
    tabTo($page, 'a[href$="/devolver"]')->keys(IN_FOCUS, 'Enter')->assertPathIs("/bloqueos/{$this->blocker->id}/devolver")->assertScript(FITS);
    // Sin motivo: lo dice y lleva a él.
    tabTo($page, 'main button[type=submit]')->keys(IN_FOCUS, 'Enter')->assertSee('Escribe el motivo.')->assertScript('document.activeElement.id', 'reason')->assertScript(FITS)
        ->keys('#reason', ['F', 'a', 'l', 't', 'a']);
    tabTo($page, 'main button[type=submit]')->keys(IN_FOCUS, 'Enter')->assertSee('El bloqueo está devuelto.')->assertSee('Falta')->assertScript(FITS)->assertNoJavaScriptErrors();

    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::Returned);
});

test('T5: descartar con un motivo larguísimo cabe en un móvil, también si ha cambiado', function () {
    $page = visit("/bloqueos/{$this->blocker->id}/descartar", NARROW)->assertSee('no se puede deshacer')->fill('#reason', str_repeat('Larguísimo', 200))->assertScript(FITS);
    correct($this->ana, $this->blocker, ['context' => str_repeat('Larguísimo', 150)]);

    $page->press('Descartar para siempre')->assertSee('ha cambiado mientras lo mirabas')->assertValue('#reason', str_repeat('Larguísimo', 200))->assertScript(FITS)
        ->press('Descartar para siempre')->assertSee('El bloqueo está descartado.')->assertScript(FITS)->assertNoJavaScriptErrors();
});

test('T2: el líder lo crea ya aprobado en un móvil, y si la feature cambia de nombre lee el nuevo sin perder nada', function () {
    $page = visit("/proyectos/{$this->project->id}/bloqueos/nuevo", NARROW)
        ->select('#featureId', 'Pago con tarjeta')->fill('#stopped', 'La pantalla de pago')->fill('#consequence', 'Se retrasa.')->press('Siguiente')->assertSee('Paso 2 de 3')
        ->fill('#decision', '¿Qué tarjetas?')->fill('#context', 'Cada una cobra.')->click('Con texto libre')->select('#suggestedAreaId', 'Legal')->fill('#suggestedDeadline', '2027-01-11')
        ->press('Siguiente')->assertSee('Paso 3 de 3')->assertNotChecked('#approveNow')->assertDontSee('Fecha límite');
    // Con el teclado.
    tabTo($page, '#approveNow')->keys(IN_FOCUS, 'Space')->assertSee('Resumen para toda la organización')->assertScript(FITS)->assertScript('document.activeElement.id', 'approveNow')
        ->select('#personId', 'Marta')->fill('#summary', 'No se puede cobrar');
    $this->feature->update(['name' => 'Cobros']);

    // Ver el nombre nuevo al volver al último paso no cuenta como haberlo leído.
    $page->press('Cambiar qué hace falta')->assertSee('Paso 2 de 3')->press('Siguiente')->assertSee('Paso 3 de 3');
    $page->press('Enviar')->assertSee('No se ha creado nada: la feature ha cambiado de nombre')->assertSee('Cobros')->assertScript('document.activeElement.id', 'changes-title')->assertScript(FITS);
    expectStillChosen($page, $this)->press('Enviar')->assertSee('El bloqueo está creado y aprobado.')->assertNoJavaScriptErrors();
    expect(Blocker::query()->orderByDesc('id')->firstOrFail()->status)->toBe(BlockerStatus::Waiting);
});

test('T2: si al marcar «Aprobarlo ya» falla la red, al enviarlo se ve también el nombre nuevo', function () {
    $page = visit("/proyectos/{$this->project->id}/bloqueos/nuevo", NARROW)
        ->select('#featureId', 'Pago con tarjeta')->fill('#stopped', 'La pantalla de pago')->fill('#consequence', 'Se retrasa.')->press('Siguiente')->assertSee('Paso 2 de 3')
        ->fill('#decision', '¿Qué tarjetas?')->fill('#context', 'Cada una cobra.')->click('Con texto libre')->press('Siguiente')->assertSee('Paso 3 de 3');
    $this->feature->update(['name' => 'Cobros']);
    $page->script('(() => { const real = window.fetch; window.fetch = () => { window.fetch = real; return Promise.reject(new TypeError("Failed to fetch")); }; })()');

    $page->click('#approveNow')->assertSee('No se ha podido conectar.')->press('Enviar')->assertSee('La feature tiene otro nombre')
        ->press('Enviar')->assertSee('Elige a quién se le pregunta.')->assertNoJavaScriptErrors();
});
