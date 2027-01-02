<?php

// Aprobar un bloqueo desde su página: qué se ve, qué se conserva y quién puede (RF-06). Lo que pasa en el navegador tras
// un 409 o un fallo se comprueba en tests/Browser.

use App\Domain\Blockers\Approval;
use App\Domain\Blockers\BlockerStatus;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;
use App\Livewire\ApprovalForm;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

const NOT_NOTIFIED = 'HoldBy todavía no avisa a nadie: díselo tú.';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$this->organization, $this->admin] = orgAdmin();
    $this->leader = member($this->organization, ['name' => 'Leo']);
    $this->deputy = member($this->organization, ['name' => 'Sara']);
    $this->ana = member($this->organization, ['name' => 'Ana']);
    $this->marta = member($this->organization, ['name' => 'Marta', 'email' => 'marta@tienda.example']);
    $this->legal = area($this->organization, 'Legal', $this->marta);
    $this->project = project($this->admin, $this->leader, $this->deputy, [$this->ana]);
    $this->feature = feature($this->project);
    $this->blocker = blocker($this->ana, $this->feature);
    $this->url = "/bloqueos/{$this->blocker->id}";
});

/** El formulario para aprobarlo, abierto por esa persona. */
function approvalForm(Person $person, Blocker $blocker): Testable
{
    return Livewire::actingAs($person)->test(ApprovalForm::class, ['blockerId' => $blocker->id]);
}

/** El mismo, con todo elegido salvo lo que se diga. */
function filledApprovalForm(object $test, array $data = []): Testable
{
    return approvalForm($test->leader, $test->blocker)->set([
        'areaId' => (string) $test->legal->id, 'summary' => 'No se puede cobrar', 'deadline' => '2027-01-11',
    ])->set('personId', (string) $test->marta->id)->set($data);
}

/** Si en lo que se ve del formulario se lee cada cosa después de la anterior. */
function expectReadInOrder(Testable $form, string ...$texts): void
{
    $seen = HTMLDocument::createFromString($form->html(), LIBXML_NOERROR)->body?->textContent ?? '';
    $from = 0;

    foreach ($texts as $text) {
        $found = mb_strpos($seen, $text, $from);
        expect($found)->not->toBeFalse("No se lee «{$text}» en su sitio");
        $from = (int) $found + mb_strlen($text);
    }
}

/** @return array<string, bool> A quién se ve en el desplegable, y si se puede elegir. */
function offeredPeople(Testable $form): array
{
    $options = iterator_to_array(HTMLDocument::createFromString($form->html(), LIBXML_NOERROR)->querySelectorAll('#personId option:not([value=""])'), false);

    return array_combine(
        array_map(fn (Element $option): string => trim((string) $option->textContent), $options),
        array_map(fn (Element $option): bool => ! $option->hasAttribute('disabled'), $options),
    );
}

test('CA-02: el líder o su suplente lo aprueban, y el equipo ve a quién se espera y hasta cuándo', function (string $who) {
    asPerson($this, $this->{$who})->get($this->url)->assertOk()->assertSee("{$this->url}/aprobar");
    $this->get("{$this->url}/aprobar")->assertOk()->assertSee('La pantalla de pago')->assertSee('Cada marca tiene su comisión.')->assertSee(NOT_NOTIFIED);
    approvalForm($this->{$who}, $this->blocker)->set('areaId', (string) $this->legal->id)
        ->set(['personId' => (string) $this->marta->id, 'summary' => 'No se puede cobrar', 'deadline' => '2027-01-11'])
        ->call('submit')->assertHasNoErrors()->assertRedirect($this->url);

    expect([$this->blocker->refresh()->status, $this->blocker->assignee_id])->toBe([BlockerStatus::Waiting, $this->marta->id]);
    asPerson($this, $this->ana)->get($this->url)->assertOk()->assertSeeInOrder([
        'Esperando', 'A quién se espera', 'Marta', 'Legal', '11 de enero de 2027', 'No se puede cobrar', NOT_NOTIFIED,
        'Historial', "{$this->{$who}->name} lo aprobó, con fecha límite del 11 de enero de 2027, y quedó esperando a Marta, de Legal", 'el 31 de diciembre de 2026 a las 11:00',
    ])->assertDontSee("{$this->url}/aprobar")->assertDontSee('marta@tienda.example')->assertDontSee('Quien lo apruebe decidirá');
})->with(['leader', 'deputy']);

test('CA-02: nada dice que se haya avisado a nadie', function () {
    $form = filledApprovalForm($this);
    $pages = [$form->html()];
    $form->call('submit');
    expect(session('status'))->toBe('El bloqueo está aprobado. '.NOT_NOTIFIED);
    array_push($pages, ...array_map(fn (string $url): string => (string) asPerson($this, $this->leader)->get($url)->getContent(), [$this->url, "/proyectos/{$this->project->id}"]));

    foreach ($pages as $page) {
        expect(str_replace(NOT_NOTIFIED, '', $page))->not->toMatch('/avisad|hemos avis|se le avis|correo/i');
    }
});

test('CA-01: sin área, persona, resumen o fecha no se aprueba, y se conserva lo escrito', function () {
    $before = everythingBlocked();
    approvalForm($this->leader, $this->blocker)->set(['summary' => '  ', 'deadline' => ''])->call('submit')
        ->assertHasErrors(['areaId', 'personId', 'summary', 'deadline'])->assertNoRedirect()->assertDispatched('focus-field', id: 'areaId')
        ->assertSee('No se ha aprobado. Revisa lo señalado.');

    filledApprovalForm($this, ['deadline' => ''])->call('submit')->assertHasErrors(['deadline'])->assertHasNoErrors(['areaId', 'personId', 'summary'])
        ->assertSet('personId', (string) $this->marta->id)->assertSet('summary', 'No se puede cobrar')->assertDispatched('focus-field', id: 'deadline');
    expect(everythingBlocked())->toEqual($before);
});

test('CA-80: lo sugerido aparece relleno y se puede cambiar', function () {
    $design = area($this->organization, 'Diseño', $this->ana);
    correct($this->ana, $this->blocker, ['suggestedAreaId' => $design->id, 'suggestedDeadline' => new DateTimeImmutable('2027-02-15')]);

    filledApprovalForm($this)->call('submit')->assertRedirect($this->url);
    expect([$this->blocker->refresh()->area_id, $this->blocker->deadline?->format('Y-m-d')])->toBe([$this->legal->id, '2027-01-11']);

    $other = blocker($this->ana, $this->feature, ['suggestedAreaId' => $design->id, 'suggestedDeadline' => new DateTimeImmutable('2027-02-15')]);
    $form = approvalForm($this->leader, $other)->assertSet('areaId', (string) $design->id)->assertSet('deadline', '2027-02-15')->assertSet('personId', '')
        ->assertSee('Sugerencia: Diseño.')->assertSee('Sugerencia: 15 de febrero de 2027.');
    expect(offeredPeople($form))->toBe(['Ana' => true]);
});

test('CA-80: una fecha sugerida que ya ha pasado no se rellena', function (string $now, string $shown) {
    correct($this->ana, $this->blocker, ['suggestedDeadline' => new DateTimeImmutable('2027-01-05')]);
    $this->travelTo($now);

    $form = approvalForm($this->leader, $this->blocker)->assertSet('deadline', $shown);
    $shown === '' ? $form->assertSee('La fecha sugerida, 5 de enero de 2027, ya ha pasado.') : $form->assertSee('Sugerencia: 5 de enero de 2027.');
})->with([
    'el día antes' => ['2027-01-04 10:00:00 UTC', '2027-01-05'],
    // En España ya es ese día.
    'el mismo día' => ['2027-01-04 23:30:00 UTC', ''],
    'después' => ['2027-01-20 10:00:00 UTC', ''],
]);

test('RF-06: el resumen empieza con lo que está parado', function () {
    $form = filledApprovalForm($this);
    approvalForm($this->leader, $this->blocker)->assertSet('summary', 'La pantalla de pago');

    $form->call('submit');
    expect($this->blocker->refresh()->summary)->toBe('No se puede cobrar')->and($this->blocker->stopped)->toBe('La pantalla de pago');
});

test('CA-81: no se elige a quien no ha activado su cuenta', function () {
    $nora = member($this->organization, ['name' => 'Nora'], activated: false);
    $this->legal->people()->attach($nora, ['organization_id' => $this->organization->id]);
    $note = 'Para elegir a alguien «Sin activar», pide a quien administra la organización que le dé un enlace.';
    $form = filledApprovalForm($this)->assertSee($note)->assertDontSee($this->admin->name);

    expect(offeredPeople($form))->toBe(['Marta' => true, 'Nora (Sin activar)' => false]);
    $before = everythingBlocked();
    $form->set('personId', (string) $nora->id)->call('submit')->assertHasErrors(['personId'])->assertSee('Esa persona no tiene la cuenta activada.');
    expect(everythingBlocked())->toEqual($before);

    // Si todas pueden, no hay nada que pedir.
    $nora->forceFill(['activated_at' => now(), 'first_activated_at' => now(), 'password' => 'otra-clave-de-prueba'])->save();
    filledApprovalForm($this)->assertDontSee($note);
});

test('RF-06: dos personas del área que se llaman igual se distinguen por su correo', function () {
    $other = member($this->organization, ['name' => 'MARTA', 'email' => 'otra@tienda.example']);
    $nora = member($this->organization, ['name' => 'Nora', 'email' => 'nora@tienda.example']);
    $this->legal->people()->attach([$other->id, $nora->id], ['organization_id' => $this->organization->id]);

    expect(array_keys(offeredPeople(filledApprovalForm($this))))->toEqualCanonicalizing(['Marta, marta@tienda.example', 'MARTA, otra@tienda.example', 'Nora']);
});

test('RF-06: un área sin nadie lo dice, y al cambiar de área hay que volver a elegir a la persona', function () {
    $empty = area($this->organization, 'Diseño');
    $form = filledApprovalForm($this)->set('areaId', (string) $empty->id)->assertSet('personId', '')->assertSee('No hay nadie en esta área.');

    expect(offeredPeople($form))->toBe([])->and(offeredPeople($form->set('areaId', '')))->toBe([]);
    $form->assertSee('Elige antes el área')->assertDontSee('No hay nadie en esta área.');
});

test('RF-06: lo que se envía a mano se rechaza y nada cambia', function (Closure $data, string $problem) {
    $data = $data->call($this);
    $before = everythingBlocked();

    filledApprovalForm($this, $data)->call('submit')->assertHasErrors(array_keys($data))->assertSee($problem);
    expect(everythingBlocked())->toEqual($before);
})->with([
    'una persona de otra área' => [fn () => ['personId' => (string) $this->ana->id], 'Esa persona no está en esta área.'],
    'la fecha de hoy' => [fn () => ['deadline' => '2026-12-31'], 'La fecha tiene que ser posterior a hoy.'],
    'una fecha anterior' => [fn () => ['deadline' => '2026-12-01'], 'La fecha tiene que ser posterior a hoy.'],
    'algo que no es una fecha' => [fn () => ['deadline' => 'mañana'], 'No se ha entendido la fecha.'],
]);

test('RNF-04: un resumen demasiado largo se rechaza', function () {
    $long = str_repeat('a', Approval::SUMMARY_MAX_LENGTH + 1);

    filledApprovalForm($this, ['summary' => $long])->call('submit')->assertHasErrors(['summary'])->assertSet('summary', $long)
        ->assertSee('Es demasiado largo: 200 caracteres como máximo.');
    filledApprovalForm($this, ['summary' => "Dos\nlíneas"])->call('submit')->assertHasErrors(['summary']);
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::PendingApproval);
});

test('RNF-02: lo de otra organización no se encuentra', function (string $field) {
    [$south] = orgAdmin('Tienda Sur');
    $nico = member($south, ['name' => 'Nico de fuera']);
    $sales = area($south, 'Ventas', $nico);
    $before = everythingBlocked();

    filledApprovalForm($this, [$field => (string) ['areaId' => $sales->id, 'personId' => $nico->id][$field]])
        ->assertDontSee('Nico de fuera')->call('submit')->assertStatus($field === 'areaId' ? 200 : 404);
    filledApprovalForm($this, [$field => 'otra cosa'])->call('submit')->assertStatus(404);
    expect(everythingBlocked())->toEqual($before);
})->with(['areaId', 'personId']);

test('CA-03: un miembro no puede aprobar', function () {
    [, $foreign] = orgAdmin('Tienda Sur');
    $before = everythingBlocked();

    asPerson($this, $this->ana)->get($this->url)->assertDontSee("{$this->url}/aprobar");
    $this->get("{$this->url}/aprobar")->assertForbidden()->assertDontSee('marta@tienda.example');
    asPerson($this, $foreign)->get("{$this->url}/aprobar")->assertNotFound();
    approvalForm($this->ana, $this->blocker)->assertForbidden();
    approvalForm($foreign, $this->blocker)->assertNotFound();
    expect(everythingBlocked())->toEqual($before);
});

test('CA-03: a quien no puede aprobar no se le dice si ya está decidido', function () {
    approve($this->leader, $this->blocker, newApproval($this->legal, $this->marta));
    [, $foreign] = orgAdmin('Tienda Sur');

    foreach ([$this->ana, $this->marta, $this->admin] as $person) {
        asPerson($this, $person)->get("{$this->url}/aprobar")->assertForbidden()->assertDontSee('Esperando');
    }

    asPerson($this, $foreign)->get("{$this->url}/aprobar")->assertNotFound();
});

test('CA-90: quien deja de liderar con el formulario abierto no sigue', function (string $action) {
    $form = filledApprovalForm($this);
    changeLeader($this->admin, $this->project, $this->marta);

    $form->call($action)->assertForbidden();
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::PendingApproval);
    asPerson($this, $this->marta)->get("{$this->url}/aprobar")->assertOk();
})->with(['submit', 'showChanges']);

test('CA-82: no se aprueba un texto que ha cambiado: se ve qué ha cambiado y se conserva lo elegido', function () {
    $form = filledApprovalForm($this);
    correct($this->ana, $this->blocker, ['context' => 'Una marca ya no se admite.']);
    correct($this->ana, $this->blocker, ['context' => 'Una marca ya no se admite.', 'decision' => '¿Cuáles quitamos?']);

    $form->call('submit')->assertStatus(409)->assertContent('Ha cambiado mientras lo mirabas y no se ha aprobado.');
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::PendingApproval);

    $form = filledApprovalForm($this);
    correct($this->ana, $this->blocker, ['context' => 'El último.']);
    $form->assertDontSee('Ana lo corrigió')->call('showChanges')->assertDispatched('focus-field', id: 'changes-title')
        ->assertSet('personId', (string) $this->marta->id)->assertSet('summary', 'No se puede cobrar')->assertSet('deadline', '2027-01-11');
    expectReadInOrder($form, 'No se ha aprobado: ha cambiado mientras lo mirabas', 'Ana lo corrigió', 'Qué hay que decidir', 'Antes:', '¿Cuáles quitamos?', 'Después:', '¿Qué tarjetas se admiten?', 'Antes:', 'Una marca ya no se admite.', 'Después:', 'El último.');
    // Lo de antes de abrirlo no es un cambio, y lo que llegue después no se enseña como leído hasta pedirlo.
    $form->assertDontSee('Ana lo creó');
    correct($this->ana, $this->blocker, ['context' => 'Aún sin leer.']);
    $form->call('$refresh');
    expect(substr_count($form->html(), 'Ana lo corrigió'))->toBe(1);
    $form->call('submit')->assertStatus(409);

    $form = filledApprovalForm($this);
    correct($this->ana, $this->blocker, ['context' => 'Ahora sí.']);
    // Sigue a la vista mientras se decide, y ya cuenta como leído.
    $form->call('showChanges')->set('deadline', '2027-01-12')->assertSee('Ana lo corrigió')->call('submit')->assertRedirect($this->url);
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::Waiting);
});

const UPDATED = 'y lo que no habías tocado se ha puesto al día.';

/** Lo sugerido al abrir el formulario, y lo que pone después una corrección. */
function suggestions(object $test): array
{
    $design = area($test->organization, 'Diseño', $test->ana);

    return [
        ['stopped' => 'La pantalla de pago', 'suggestedAreaId' => $test->legal->id, 'suggestedDeadline' => new DateTimeImmutable('2027-01-11')],
        ['stopped' => 'El cobro en tienda', 'suggestedAreaId' => $design->id, 'suggestedDeadline' => new DateTimeImmutable('2027-02-15')],
    ];
}

test('CA-82: lo que vino relleno y nadie ha tocado se pone al día', function () {
    [$first, $second] = suggestions($this);
    correct($this->ana, $this->blocker, $first);
    $form = approvalForm($this->leader, $this->blocker)->assertSet('areaId', (string) $this->legal->id)->assertSet('deadline', '2027-01-11');

    correct($this->ana, $this->blocker, $second);
    // Hasta que el líder lo ve, nada se mueve.
    $form->call('$refresh')->assertSet('summary', 'La pantalla de pago')->assertSet('areaId', (string) $this->legal->id)->assertSet('deadline', '2027-01-11');
    $form->call('showChanges')->assertSet('summary', 'El cobro en tienda')->assertSet('areaId', (string) $second['suggestedAreaId'])->assertSet('deadline', '2027-02-15')->assertSee(UPDATED);
    expect(offeredPeople($form))->toBe(['Ana' => true]);
    // Sigue dicho mientras se decide, aunque el siguiente cambio no toque ningún campo.
    correct($this->ana, $this->blocker, [...$second, 'context' => 'Otro contexto.']);
    $form->call('showChanges')->assertSee(UPDATED);

    // Lo que se acaba de poner al día tampoco lo ha tocado nadie.
    correct($this->ana, $this->blocker, [...$first, 'stopped' => 'El recibo']);
    $form->call('showChanges')->assertSet('summary', 'El recibo')->assertSet('areaId', (string) $this->legal->id)->assertSet('deadline', '2027-01-11');

    // Sin sugerencias quedan vacíos, y se rellenan si vuelve a haberlas.
    correct($this->ana, $this->blocker, ['suggestedAreaId' => null, 'suggestedDeadline' => null]);
    $form->call('showChanges')->assertSet('areaId', '')->assertSet('deadline', '');
    correct($this->ana, $this->blocker, $second);
    $form->call('showChanges')->assertSet('areaId', (string) $second['suggestedAreaId'])->assertSet('deadline', '2027-02-15');
});

test('CA-82: al ponerse al día, una fecha sugerida que ya ha pasado no se rellena', function (string $now, string $shown) {
    [$first, $second] = suggestions($this);
    correct($this->ana, $this->blocker, $first);
    $form = approvalForm($this->leader, $this->blocker);
    correct($this->ana, $this->blocker, [...$second, 'suggestedDeadline' => new DateTimeImmutable('2027-01-05')]);
    $this->travelTo($now);

    $form->call('showChanges')->assertSet('deadline', $shown)->assertSet('summary', 'El cobro en tienda');
})->with([
    'el día antes' => ['2027-01-04 10:00:00 UTC', '2027-01-05'],
    // En España ya es ese día.
    'el mismo día' => ['2027-01-04 23:30:00 UTC', ''],
]);

test('CA-82: lo que el líder ha cambiado no se pisa', function (array $touched) {
    [$first, $second] = suggestions($this);
    correct($this->ana, $this->blocker, $first);
    $form = approvalForm($this->leader, $this->blocker)->set($touched);
    $updated = ['areaId' => (string) $second['suggestedAreaId'], 'summary' => 'El cobro en tienda', 'deadline' => '2027-02-15'];
    $fields = array_combine(array_keys($updated), array_keys($updated));

    correct($this->ana, $this->blocker, $second);
    $form->call('showChanges');
    expect(array_map($form->get(...), $fields))->toBe([...$updated, ...$touched]);
    count($touched) === 3 ? $form->assertDontSee(UPDATED)->assertSee('sigue abajo: si te vale, vuelve a aprobarlo.') : $form->assertSee(UPDATED);

    // Aunque una corrección coincida con lo que puso, sigue siendo suyo.
    correct($this->ana, $this->blocker, ['stopped' => 'Lo mío', 'suggestedAreaId' => null, 'suggestedDeadline' => new DateTimeImmutable('2027-01-20')]);
    $form->call('showChanges');
    correct($this->ana, $this->blocker, $second);
    $form->call('showChanges');
    expect(array_map($form->get(...), $fields))->toBe([...$updated, ...$touched]);
})->with([
    'el resumen' => [['summary' => 'Lo mío']],
    'la fecha' => [['deadline' => '2027-01-20']],
    'el área' => [['areaId' => '']],
    'el resumen, vaciado, y la fecha' => [['summary' => '', 'deadline' => '2027-01-20']],
    'los tres' => [['areaId' => '', 'summary' => 'Lo mío', 'deadline' => '']],
]);

test('CA-82: con una persona elegida, su área no cambia', function () {
    [$first, $second] = suggestions($this);
    correct($this->ana, $this->blocker, $first);
    $form = approvalForm($this->leader, $this->blocker)->set('personId', (string) $this->marta->id);
    correct($this->ana, $this->blocker, $second);

    $form->call('showChanges')->assertSet('areaId', (string) $this->legal->id)->assertSet('personId', (string) $this->marta->id)
        ->assertSet('summary', 'El cobro en tienda')->assertSet('deadline', '2027-02-15')->assertSee('Sugerencia: Diseño.');
    $form->call('submit')->assertRedirect($this->url);
    expect($this->blocker->refresh()->assignee_id)->toBe($this->marta->id)->and($this->blocker->area_id)->toBe($this->legal->id);
});

test('CA-82: el cambio se enseña antes que los errores', function (array $wrong, string $field, Closure $change) {
    $form = filledApprovalForm($this, $wrong);
    $change->call($this);

    $form->call('submit')->assertStatus(409)->assertContent('Ha cambiado mientras lo mirabas y no se ha aprobado.');
    // El navegador sigue con lo que tenía, y lo vuelve a enviar al pedir los cambios.
    $form = filledApprovalForm($this, $wrong);
    $change->call($this, 'Otra vez');
    $form->call('showChanges')->assertHasNoErrors()->assertSee('No se ha aprobado: ha cambiado mientras lo mirabas')->assertSet($field, $wrong[$field]);
    $form->call('submit')->assertHasErrors($field)->assertSet($field, $wrong[$field]);
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::PendingApproval);
})->with([
    'sin persona' => [['personId' => ''], 'personId'],
    'sin resumen' => [['summary' => ''], 'summary'],
    'un resumen demasiado largo' => [['summary' => str_repeat('a', 201)], 'summary'],
    'una fecha que ya ha pasado' => [['deadline' => '2026-12-01'], 'deadline'],
    'una fecha que no existe' => [['deadline' => '2027-02-31'], 'deadline'],
])->with([
    'corregido' => [function (string $context = 'Otro contexto') {
        correct($this->ana, $this->blocker, ['context' => $context]);
    }],
    'otro nombre en la feature' => [function (string $name = 'Cobros') {
        $this->feature->update(['name' => $name]);
    }],
]);

test('CA-90: a quien deja de liderar no se le enseña el cambio, aunque le falte algo', function () {
    $form = filledApprovalForm($this, ['personId' => '']);
    correct($this->ana, $this->blocker, ['context' => 'Solo para el equipo.']);
    changeLeader($this->admin, $this->project, $this->marta);

    $form->call('submit')->assertForbidden()->assertDontSee('Ha cambiado mientras lo mirabas');
});

test('CA-90: a quien deja de liderar justo al aprobar no se le dice que ha cambiado', function () {
    $form = filledApprovalForm($this);
    correct($this->ana, $this->blocker, ['context' => 'Lo nuevo.']);
    // Entre que se rechaza por haber cambiado y se prepara la respuesta.
    $lost = false;
    Event::listen(TransactionRolledBack::class, function () use (&$lost): void {
        if (! $lost) {
            $lost = true;
            changeLeader($this->admin, $this->project, $this->marta);
        }
    });

    $form->call('submit')->assertForbidden()->assertDontSee('Ha cambiado mientras lo mirabas');
    expect($lost)->toBeTrue();
});

test('CA-82: al ver lo que ha cambiado no quedan los errores del intento anterior', function () {
    $form = filledApprovalForm($this, ['summary' => '']);
    $form->call('submit')->assertHasErrors('summary')->set('summary', 'No se puede cobrar');
    correct($this->ana, $this->blocker, ['context' => 'Otra cosa.']);

    $form->call('showChanges')->assertHasNoErrors()->assertDontSee('Revisa lo señalado');
});

test('RF-06: no se aprueba si la feature ha cambiado de nombre', function () {
    $form = filledApprovalForm($this);
    $this->feature->update(['name' => 'Cobros']);
    $form->call('submit')->assertStatus(409);

    $form = filledApprovalForm($this);
    $this->feature->update(['name' => 'Cobros con tarjeta']);
    $form->call('showChanges');
    expectReadInOrder($form, 'No se ha aprobado', 'La feature tiene otro nombre', 'Antes:', 'Cobros', 'Después:', 'Cobros con tarjeta');
    $form->assertSet('personId', (string) $this->marta->id)->call('submit')->assertRedirect($this->url);
});

test('RF-06: elegir otra feature al corregir no se confunde con cambiarle el nombre', function () {
    $form = filledApprovalForm($this);
    correct($this->ana, $this->blocker, ['featureId' => feature($this->project, 'Envíos')->id]);

    $form->call('showChanges')->assertDontSee('La feature tiene otro nombre');
    expectReadInOrder($form, 'Ana lo corrigió', 'Feature', 'Antes:', 'Pago con tarjeta', 'Después:', 'Envíos');
    $form->call('submit')->assertRedirect($this->url);
});

test('RF-06: un nombre que cambia y vuelve al de antes también se enseña', function () {
    $form = filledApprovalForm($this);
    $this->feature->update(['name' => 'Cobros']);
    $form->call('showChanges');
    $this->feature->update(['name' => 'Pago con tarjeta']);
    $form->call('showChanges');

    expectReadInOrder($form, 'Antes:', 'Pago con tarjeta', 'Después:', 'Cobros', 'Antes:', 'Cobros', 'Después:', 'Pago con tarjeta');
    $form->call('submit')->assertRedirect($this->url);
});

test('CA-22: lo ya aprobado no se da por no aprobado, aunque a lo enviado le falte algo', function (array $data) {
    $form = filledApprovalForm($this, $data);
    approve($this->deputy, $this->blocker, newApproval($this->legal, $this->marta));

    $form->call('submit')->assertStatus(409)->assertContent('Está «Esperando» y ya no se puede aprobar.');
})->with([[['summary' => '']], [['deadline' => 'x']], [['deadline' => '']]]);

test('CA-22: con un error a la vista, si otra persona lo aprueba deja de decir que se revise', function () {
    $form = filledApprovalForm($this, ['summary' => '']);
    $form->call('submit')->assertSee('Revisa lo señalado');
    approve($this->deputy, $this->blocker, newApproval($this->legal, $this->marta));

    $form->call('$refresh')->assertSee('ya no se puede aprobar')->assertDontSee('Revisa lo señalado');
});

test('RF-06: repetir el mismo envío cuenta como uno, aunque entretanto haya cambiado el día', function () {
    $form = filledApprovalForm($this, ['deadline' => '2027-01-01']);
    approve($this->leader, $this->blocker, newApproval($this->legal, $this->marta, ['summary' => 'No se puede cobrar', 'deadline' => new DateTimeImmutable('2027-01-01')]));
    $before = everythingBlocked();

    $this->travelTo('2027-01-01 10:00:00 UTC');
    $form->call('submit')->assertRedirect($this->url);
    expect(everythingBlocked())->toEqual($before);
});

test('CA-22: a quien llega después se le dice que ya está aprobado', function () {
    $form = filledApprovalForm($this);
    approve($this->deputy, $this->blocker, newApproval($this->legal, $this->marta));
    $before = everythingBlocked();

    $form->call('submit')->assertStatus(409)->assertContent('Está «Esperando» y ya no se puede aprobar.');
    expect(everythingBlocked())->toEqual($before);
});

test('CA-22: después de otra aprobación, el formulario enseña quién lo aprobó y deja de estar', function (string $action) {
    $form = filledApprovalForm($this);
    approve($this->deputy, $this->blocker, newApproval($this->legal, $this->marta));

    $form->call($action)->assertDontSee('Fecha límite');
    expectReadInOrder($form, 'Está «Esperando» y ya no se puede aprobar.', 'Sara lo aprobó, con fecha límite del 11 de enero de 2027, y quedó esperando a Marta', 'Ver el bloqueo');
})->with(['showChanges', '$refresh']);

test('T3: solo se aprueba lo que está por aprobar', function (BlockerStatus $status) {
    $form = filledApprovalForm($this);
    putInStatus($this->blocker, $status);
    $before = everythingBlocked();

    $form->call('submit')->assertStatus(409);
    asPerson($this, $this->leader)->get($this->url)->assertOk()->assertDontSee("{$this->url}/aprobar");
    $this->followingRedirects()->get("{$this->url}/aprobar")->assertOk()->assertSee('Historial')->assertSee("Está «{$status->label()}» y ya no se puede aprobar.");
    expect(everythingBlocked())->toEqual($before);
})->with([BlockerStatus::Returned, BlockerStatus::Waiting, BlockerStatus::Resolved, BlockerStatus::Discarded, BlockerStatus::Cancelled]);

test('RF-06: lo que se ha leído no se cambia desde el navegador', function (string $property, mixed $value) {
    expect(fn () => filledApprovalForm($this)->set($property, $value))->toThrow(CannotUpdateLockedPropertyException::class);
})->with([['blockerId', 999], ['version', 9], ['feature', 'Otra'], ['firstVersion', 9], ['featureId', 999], ['renames', []]]);

test('RF-06: lo que ya no está por aprobar sigue a la vista, en su orden', function () {
    $named = function (string $name, BlockerStatus $status, ?string $deadline = null): void {
        $blocker = putInStatus(blocker($this->ana, $this->feature, ['stopped' => $name]), $status);
        $deadline === null || DB::table('blockers')->where('id', $blocker->id)->update(['deadline' => $deadline, 'assignee_id' => $this->marta->id, 'area_id' => $this->legal->id]);
    };
    $named('Descartado uno', BlockerStatus::Discarded);
    $named('Espera más', BlockerStatus::Waiting, '2027-03-01');
    $named('Espera menos', BlockerStatus::Waiting, '2027-01-20');
    $named('Devuelto uno', BlockerStatus::Returned);

    asPerson($this, $this->ana)->get("/proyectos/{$this->project->id}")->assertOk()->assertSeeInOrder([
        'Por aprobar', 'La pantalla de pago', 'Los demás', 'Devuelto uno', 'Devuelto', 'Espera menos', 'Esperando a Marta, de Legal, hasta el 20 de enero de 2027',
        'Espera más', 'hasta el 1 de marzo de 2027', 'Descartado uno', 'Descartado', 'Features',
    ])->assertSee('/bloqueos/'.Blocker::query()->where('stopped', 'Devuelto uno')->sole()->id);
});

test('RF-06: sin otros bloqueos no sale «Los demás»', function () {
    asPerson($this, $this->ana)->get("/proyectos/{$this->project->id}")->assertOk()->assertDontSee('Los demás');
});
