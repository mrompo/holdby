<?php

// Corregir un bloqueo desde su página: quién puede, qué ve el equipo y qué pasa si ha cambiado (RF-08). Que lo
// escrito sigue en la pantalla tras un 409 se comprueba en tests/Browser.

use App\Domain\Blockers\AnswerOption;
use App\Domain\Blockers\AnswerType;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerStatus;
use App\Infrastructure\Access\Person;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$this->organization, $this->admin] = orgAdmin();
    $this->leader = member($this->organization, ['name' => 'Leo']);
    $this->deputy = member($this->organization, ['name' => 'Sara']);
    $this->ana = member($this->organization, ['name' => 'Ana']);
    $this->nico = member($this->organization, ['name' => 'Nico']);
    $this->project = project($this->admin, $this->leader, $this->deputy, [$this->ana, $this->nico]);
    $this->feature = feature($this->project);
    $this->blocker = blocker($this->ana, $this->feature);
    $this->url = "/bloqueos/{$this->blocker->id}";
});

test('RF-18: el historial avisa solo de los cambios que pueden no apreciarse', function () {
    $note = 'Solo cambian los espacios, los saltos de línea o caracteres que por sí solos no se ven.';
    correct($this->ana, $this->blocker, ['context' => 'Cada  marca tiene su comisión.']);
    asPerson($this, $this->ana)->get("/bloqueos/{$this->blocker->id}")->assertSeeInOrder(['Qué necesita saber quien responde', 'Antes:', 'Después:', $note]);

    $this->blocker = blocker($this->ana, $this->blocker->feature);
    correct($this->ana, $this->blocker, ['context' => 'Cada Marca tiene su comisión.']);
    asPerson($this, $this->ana)->get("/bloqueos/{$this->blocker->id}")->assertSee('Después:')->assertDontSee($note);
});

test('CA-78: se corrige mientras está por aprobar', function (string $who) {
    /** @var Person $person */
    $person = $this->{$who};
    $this->travelTo('2027-01-02 09:30:00 UTC');
    correctionForm($person, $this->blocker)->set('context', "Una marca\nya no se admite.")->call('submit')->assertHasNoErrors()->assertRedirect($this->url);

    expect([$this->blocker->refresh()->status, $this->blocker->context])->toBe([BlockerStatus::PendingApproval, "Una marca\nya no se admite."]);
    // Lo ve todo el equipo, también quien no lo ha tocado.
    asPerson($this, $this->nico)->get($this->url)->assertOk()->assertSeeInOrder([
        'Por aprobar', 'Una marca', 'Historial', 'Ana lo creó',
        "{$person->name} lo corrigió y quedó por aprobar", '2 de enero de 2027 a las 10:30',
        'Qué necesita saber quien responde', 'Antes:', 'Cada marca tiene su comisión.', 'Después:', 'Una marca',
    ]);
})->with(['quien lo creó' => 'ana', 'el líder' => 'leader', 'el suplente' => 'deputy']);

test('CA-78: si solo cambia la opción recomendada, el historial lo enseña', function () {
    correct($this->ana, $this->blocker, ['options' => [new AnswerOption('Todas'), new AnswerOption('Solo dos marcas', true)]]);

    asPerson($this, $this->ana)->get($this->url)->assertSeeInOrder(['Cómo se responde', 'Antes:', '1. Todas (recomendada)', '2. Solo dos marcas', 'Después:', '1. Todas', '2. Solo dos marcas (recomendada)']);
});

test('CA-11: al corregir uno devuelto vuelve a por aprobar', function () {
    // Devolver llega con «aprobar-bloqueos»: aquí el estado se pone a mano.
    putInStatus($this->blocker, BlockerStatus::Returned);
    correctionForm($this->ana, $this->blocker)->set('decision', '¿Se admite la tercera tarjeta?')->call('submit')->assertHasNoErrors()->assertRedirect($this->url);

    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::PendingApproval);
    asPerson($this, $this->leader)->get($this->url)->assertOk()->assertSeeInOrder([
        'Por aprobar', '¿Se admite la tercera tarjeta?', 'Ana lo corrigió y quedó por aprobar', 'Qué hay que decidir', 'Antes:', '¿Qué tarjetas se admiten?', 'Después:', '¿Se admite la tercera tarjeta?',
    ]);
});

test('RF-08: otro miembro no puede corregirlo', function () {
    $form = correctionForm($this->ana, $this->blocker)->set('decision', 'La de otra persona');
    $before = everythingBlocked();

    correctionForm($this->nico, $this->blocker)->assertForbidden();
    asPerson($this, $this->nico)->get("{$this->url}/corregir")->assertForbidden()->assertDontSee('La pantalla de pago');
    // Con el formulario de otra persona, enviado a mano.
    auth()->setUser($this->nico);
    $form->call('submit')->assertForbidden();
    expect(everythingBlocked())->toEqual($before);
});

test('CA-79: no se corrige sobre un texto que ya no es el último', function (Closure $meanwhile, string $says) {
    $form = correctionForm($this->ana, $this->blocker)->set('context', 'Lo que ha escrito Ana')->call('next')->call('next')->assertSet('step', 3);
    $meanwhile->call($this);
    $before = everythingBlocked();

    $form->call('submit')->assertStatus(409)->assertContent($says);
    expect(everythingBlocked())->toEqual($before);
})->with([
    'otra persona lo cambia' => [function () {
        correct($this->leader, $this->blocker, ['decision' => 'La de Leo']);
    }, 'Leo lo ha corregido mientras lo hacías tú. Este envío no se ha guardado. Lo que has escrito sigue aquí: cópialo antes de salir. Después vuelve al bloqueo, mira qué ha cambiado y corrígelo otra vez.'],
    'el líder lo devuelve' => [function () {
        turnDown($this->leader, $this->blocker, BlockerAction::Return);
    }, 'Leo lo ha devuelto mientras lo corregías. Este envío no se ha guardado. Lo que has escrito sigue aquí: cópialo antes de salir. Después vuelve al bloqueo, mira qué ha cambiado y corrígelo otra vez.'],
    'deja de estar por aprobar' => [function () {
        putInStatus($this->blocker, BlockerStatus::Waiting);
    }, 'Está «Esperando» y ya no se puede corregir. Este envío no se ha guardado. Lo que has escrito sigue aquí: cópialo antes de salir.'],
]);

test('CA-79: si quien se adelantó es la misma persona, no se le echa la culpa a otra', function () {
    // Se cortó la red después de guardar, o tenía el formulario en dos pestañas.
    $form = correctionForm($this->ana, $this->blocker)->set('context', 'Lo segundo que envía Ana');
    correct($this->ana, $this->blocker, ['context' => 'Lo primero que envió Ana']);

    $form->call('submit')->assertStatus(409)->assertContent('Ya habías guardado otra corrección después de abrir este formulario. Este envío no se ha guardado. Lo que has escrito sigue aquí: cópialo antes de salir. Después vuelve al bloqueo, mira qué ha cambiado y corrígelo otra vez.');
});

test('CA-79: si lo devolvió la misma persona desde otra pestaña, se le dice', function () {
    $form = correctionForm($this->leader, $this->blocker)->set('context', 'Lo que ha escrito Leo');
    turnDown($this->leader, $this->blocker, BlockerAction::Return);

    $form->call('submit')->assertStatus(409)->assertContent('Lo has devuelto después de abrir este formulario. Este envío no se ha guardado. Lo que has escrito sigue aquí: cópialo antes de salir. Después vuelve al bloqueo, mira qué ha cambiado y corrígelo otra vez.');
});

test('T6: no se corrige en los demás estados', function (BlockerStatus $status) {
    $form = correctionForm($this->leader, $this->blocker)->set('context', 'Otro');
    putInStatus($this->blocker, $status);
    $before = everythingBlocked();

    $form->call('submit')->assertStatus(409);
    // Ni se ofrece ni se abre.
    asPerson($this, $this->leader)->get($this->url)->assertOk()->assertDontSee("{$this->url}/corregir");
    $this->followingRedirects()->get("{$this->url}/corregir")->assertOk()->assertSee('Historial')->assertSee("Está «{$status->label()}» y ya no se puede corregir.");
    expect(everythingBlocked())->toEqual($before);
})->with([BlockerStatus::Waiting, BlockerStatus::Resolved, BlockerStatus::Discarded, BlockerStatus::Cancelled]);

test('CA-146: quien ya no está en el proyecto no corrige lo que creó', function () {
    $form = correctionForm($this->ana, $this->blocker)->set('context', 'Lo que ha escrito Ana');
    DB::table('model_has_roles')->where('model_id', $this->ana->id)->delete();
    $before = everythingBlocked();

    $form->call('submit')->assertForbidden();
    asPerson($this, $this->ana)->get("{$this->url}/corregir")->assertForbidden();
    expect(everythingBlocked())->toEqual($before);

    foreach ([$this->leader, $this->deputy] as $index => $person) {
        correctionForm($person, $this->blocker)->set('context', "Corregido {$index}")->call('submit')->assertRedirect($this->url);
        expect($this->blocker->refresh()->context)->toBe("Corregido {$index}");
    }
});

test('CA-146: quien sale del proyecto con el formulario abierto no pasa ni de paso', function (string $action) {
    $form = correctionForm($this->ana, $this->blocker);
    DB::table('model_has_roles')->where('model_id', $this->ana->id)->delete();
    $before = everythingBlocked();

    $form->call($action)->assertForbidden();
    expect(everythingBlocked())->toEqual($before);
})->with(['next', 'addOption', 'createFeature']);

test('RF-08: el formulario se abre con lo que pone ahora, en sus tres pasos', function () {
    $legal = area($this->organization, 'Legal');
    correct($this->ana, $this->blocker, ['suggestedAreaId' => $legal->id, 'suggestedDeadline' => new DateTimeImmutable('2027-01-11')]);

    correctionForm($this->ana, $this->blocker)
        ->assertSet('step', 1)->assertSet('featureId', (string) $this->feature->id)->assertSet('stopped', 'La pantalla de pago')->assertSet('consequence', 'El pago con tarjeta se retrasa.')
        ->assertSet('decision', '¿Qué tarjetas se admiten?')->assertSet('context', 'Cada marca tiene su comisión.')->assertSet('answerType', 'options')
        ->assertSet('options', [['text' => 'Todas', 'recommended' => true], ['text' => 'Solo dos marcas', 'recommended' => false]])
        ->assertSet('suggestedAreaId', (string) $legal->id)->assertSet('suggestedDeadline', '2027-01-11')
        ->call('next')->assertSet('step', 2)->call('next')->assertSet('step', 3)->assertSee('11 de enero de 2027')->assertSee('verá qué has cambiado');
});

test('RF-08: uno de respuesta libre se abre con dos opciones vacías, por si se cambia', function () {
    correct($this->ana, $this->blocker, ['answerType' => AnswerType::FreeText]);

    correctionForm($this->ana, $this->blocker)->assertSet('answerType', 'free_text')
        ->assertSet('options', [['text' => '', 'recommended' => false], ['text' => '', 'recommended' => false]])
        ->set('answerType', 'options')->set('options', [['text' => 'Sí', 'recommended' => false], ['text' => 'No', 'recommended' => false]])->call('submit')->assertRedirect($this->url);
    asPerson($this, $this->ana)->get($this->url)->assertSeeInOrder(['Cómo se responde', 'Antes:', 'Con texto libre', 'Después:', '1. Sí', '2. No']);
});

test('RF-08: sin cambiar nada no se reenvía', function (BlockerStatus $status) {
    putInStatus($this->blocker, $status);
    $before = everythingBlocked();

    correctionForm($this->ana, $this->blocker)->call('next')->call('next')->call('submit')->assertNoRedirect()->assertSee('No has cambiado nada')->assertSet('step', 3);
    expect(everythingBlocked())->toEqual($before);
})->with([BlockerStatus::PendingApproval, BlockerStatus::Returned]);

test('RF-08: al corregir se comprueba lo mismo que al crear', function (string $field, mixed $value, string $error, int $step) {
    $before = everythingBlocked();

    correctionForm($this->ana, $this->blocker)->set($field, $value)->call('submit')->assertHasErrors($error)->assertSet('step', $step);
    expect(everythingBlocked())->toEqual($before);
})->with([
    'un texto vacío' => ['stopped', ' ', 'stopped', 1],
    'un contexto larguísimo' => ['context', str_repeat('a', 2001), 'context', 2],
    'una fecha pasada' => ['suggestedDeadline', '2026-12-30', 'suggestedDeadline', 2],
    'una sola opción' => ['options', [['text' => 'Sí', 'recommended' => false]], 'options', 2],
]);

test('RF-08: una fecha sugerida que ha pasado se cambia al corregir', function () {
    correct($this->ana, $this->blocker, ['suggestedDeadline' => new DateTimeImmutable('2027-01-11')]);
    $this->travelTo('2027-01-12 10:00:00 UTC');
    $before = everythingBlocked();

    $form = correctionForm($this->ana, $this->blocker)->set('context', 'Otro')->call('submit')->assertHasErrors('suggestedDeadline')->assertSet('step', 2);
    expect(everythingBlocked())->toEqual($before);
    $form->set('suggestedDeadline', '')->call('submit')->assertRedirect($this->url);
    asPerson($this, $this->ana)->get($this->url)->assertSeeInOrder(['Fecha sugerida', 'Antes:', '11 de enero de 2027', 'Después:', 'Ninguna']);
});

test('RF-08: sin cambiar nada se dice eso, aunque la fecha haya pasado con el formulario abierto', function () {
    correct($this->ana, $this->blocker, ['suggestedDeadline' => new DateTimeImmutable('2027-01-01'), 'suggestedAreaId' => area($this->organization, 'Legal')->id]);
    $this->travelTo('2026-12-31 22:30:00 UTC');
    $form = correctionForm($this->ana, $this->blocker)->call('next')->call('next')->assertSet('step', 3);
    $before = everythingBlocked();

    $this->travelTo('2026-12-31 23:30:00 UTC');
    $form->call('submit')->assertNoRedirect()->assertSee('No has cambiado nada')->assertHasNoErrors('suggestedDeadline')->assertSet('step', 3);
    expect(everythingBlocked())->toEqual($before);
});

test('RF-08: cambiar solo la feature o el área con la fecha ya pasada también pide otra fecha', function (Closure $change) {
    correct($this->ana, $this->blocker, ['suggestedDeadline' => new DateTimeImmutable('2027-01-01')]);
    $this->travelTo('2026-12-31 23:30:00 UTC');
    $form = $change($this, correctionForm($this->ana, $this->blocker));
    $before = everythingBlocked();

    $form->call('submit')->assertHasErrors('suggestedDeadline')->assertNoRedirect();
    expect(everythingBlocked())->toEqual($before);
})->with([
    'la feature' => [fn ($test, $form) => $form->set('featureId', (string) feature($test->project, 'Otra')->id)],
    'el área' => [fn ($test, $form) => $form->set('suggestedAreaId', (string) area($test->organization, 'Legal')->id)],
]);

test('RF-08: repetir al día siguiente una corrección que ya se guardó la da por guardada, aunque su fecha haya pasado', function () {
    // La respuesta se perdió, y quien la envió lo intenta otra vez.
    $this->travelTo('2026-12-31 22:30:00 UTC');
    $form = correctionForm($this->ana, $this->blocker)->set('suggestedDeadline', '2027-01-01')->call('submit')->assertHasNoErrors();
    $before = everythingBlocked();
    expect($this->blocker->refresh()->version)->toBe(2);

    $this->travelTo('2026-12-31 23:30:00 UTC');
    $form->call('submit')->assertHasNoErrors()->assertRedirect($this->url);
    expect(everythingBlocked())->toEqual($before);
});

test('RF-08: con la fecha ya pasada, no se da por guardado lo que no se guardó', function (Closure $meanwhile, Closure $check) {
    $this->travelTo('2026-12-31 22:30:00 UTC');
    $form = correctionForm($this->ana, $this->blocker)->set('suggestedDeadline', '2027-01-01');
    $meanwhile($this, $form);
    $before = everythingBlocked();

    $this->travelTo('2026-12-31 23:30:00 UTC');
    $check($form);
    expect(everythingBlocked())->toEqual($before);
})->with([
    'si nadie lo ha corregido' => [fn () => null, fn ($form) => $form->call('submit')->assertHasErrors('suggestedDeadline')->assertNoRedirect()],
    'si lo mismo lo guardó otra persona' => [
        fn ($test) => correct($test->leader, $test->blocker, ['suggestedDeadline' => new DateTimeImmutable('2027-01-01')]),
        fn ($form) => $form->call('submit')->assertStatus(409),
    ],
    'si después se ha escrito otra cosa' => [
        fn ($test, $form) => $form->call('submit')->assertHasNoErrors(),
        fn ($form) => $form->set('stopped', 'Otra cosa')->call('submit')->assertStatus(409),
    ],
    'si después se ha dejado algo vacío' => [
        fn ($test, $form) => $form->call('submit')->assertHasNoErrors(),
        fn ($form) => $form->set('stopped', '')->call('submit')->assertHasErrors(['stopped', 'suggestedDeadline'])->assertNoRedirect(),
    ],
]);

test('RF-08: el bloqueo y la versión que se leyó no se cambian desde el navegador', function (string $property, mixed $value) {
    $form = correctionForm($this->ana, $this->blocker);

    expect(fn () => $form->set($property, $value))->toThrow(CannotUpdateLockedPropertyException::class);
})->with([['blockerId', 1], ['blockerId', null], ['version', 9]]);

test('RF-08: «Corregir» solo le sale a quien puede', function (string $who, bool $offered) {
    $page = asPerson($this, $this->{$who})->get($this->url)->assertOk();
    $offered ? $page->assertSee("{$this->url}/corregir") : $page->assertDontSee("{$this->url}/corregir");
})->with([['ana', true], ['leader', true], ['deputy', true], ['nico', false]]);

test('RNF-04: lo que ponía antes se enseña como texto', function () {
    $code = '<script>alert(1)</script>';
    correct($this->ana, $this->blocker, ['context' => $code, 'options' => [new AnswerOption($code), new AnswerOption('No')]]);
    correct($this->ana, $this->blocker, []);

    asPerson($this, $this->ana)->get($this->url)->assertSee($code)->assertDontSee($code, escape: false);
});

test('RNF-02: el bloqueo de otra organización no se abre para corregirlo', function () {
    [, $foreign] = orgAdmin('Tienda Sur');

    correctionForm($foreign, $this->blocker)->assertNotFound();
    asPerson($this, $foreign)->get("{$this->url}/corregir")->assertNotFound();
});

test('RF-08: hasta que carga su JavaScript, el formulario para corregir no deja escribir ni enviar', function () {
    $form = correctionForm($this->ana, $this->blocker);

    expect($form->html())->toMatch('/<fieldset[^>]* disabled/')
        ->and($form->call('next')->html())->not->toMatch('/<fieldset[^>]* disabled/');
});
