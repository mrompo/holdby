<?php

// Crear un bloqueo y aprobarlo a la vez, si lo hace quien puede aprobarlo (RF-06).

use App\Application\Blockers\CreateBlocker;
use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Projects\UpdateProject;
use App\Domain\Blockers\ApprovalRejected;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerStatus;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerEvent;
use App\Infrastructure\Projects\ProjectTeam;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

const APPROVE_NOW = 'Aprobarlo ya';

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
});

/** El último paso de un bloqueo nuevo, con esas sugerencias. */
function lastStep(object $test, ?Person $person = null, array $data = []): Testable
{
    return filledBlockerForm($person ?? $test->leader, $test->feature, [
        'suggestedAreaId' => (string) $test->legal->id, 'suggestedDeadline' => '2027-01-11', ...$data,
    ])->call('next')->call('next')->assertSet('step', 3);
}

/** El mismo, ya marcado y con la persona elegida. */
function approvingNow(object $test, ?Person $person = null): Testable
{
    return lastStep($test, $person)->set('approveNow', true)->set('personId', (string) $test->marta->id);
}

/** Lo que pone en los eventos del historial, en orden. */
function recordedActions(): array
{
    return BlockerEvent::query()->orderBy('id')->get()->map(fn (BlockerEvent $event): array => [$event->action, $event->version])->all();
}

test('T2: lo que crea el líder con todos los datos no necesita aprobación', function (string $who) {
    approvingNow($this, $this->{$who})->assertSee('Al enviarlo queda esperando a esa persona. HoldBy todavía no avisa a nadie: díselo tú.')
        ->call('submit')->assertHasNoErrors()->assertRedirect('/bloqueos/'.Blocker::query()->sole()->id);

    $blocker = Blocker::query()->sole();
    expect([$blocker->status, $blocker->area_id, $blocker->assignee_id, $blocker->summary, $blocker->deadline?->format('Y-m-d'), $blocker->created_by_id])
        ->toBe([BlockerStatus::Waiting, $this->legal->id, $this->marta->id, 'La pantalla de pago', '2027-01-11', $this->{$who}->id]);
    asPerson($this, $this->ana)->get("/bloqueos/{$blocker->id}")
        ->assertSeeInOrder(['Esperando', 'A quién se espera', 'Marta', 'Historial', 'lo creó y quedó por aprobar', 'lo aprobó, con fecha límite del 11 de enero de 2027, y quedó esperando a Marta']);
})->with(['el líder' => 'leader', 'su suplente' => 'deputy']);

test('T2: al guardarlo se dice que está aprobado y que hay que avisar', function () {
    approvingNow($this)->call('submit');

    expect(session('status'))->toBe('El bloqueo está creado y aprobado. HoldBy todavía no avisa a nadie: díselo tú.');
});

test('T2: aprobar al crear se pide a propósito', function () {
    $form = lastStep($this)->assertSee(APPROVE_NOW)->assertSet('approveNow', false)->assertDontSee('Resumen para toda la organización')->assertSee('Al enviarlo queda por aprobar.');

    $form->set('approveNow', true)->assertSee('Resumen para toda la organización')->assertSee('Sugerencia: Legal.')->assertSee('Marta')
        ->assertSet('areaId', (string) $this->legal->id)->assertSet('personId', '')->assertSet('summary', 'La pantalla de pago')->assertSet('deadline', '2027-01-11');
    // Lo ya cambiado no se pierde por desmarcarla y volver a marcarla.
    $form->set('summary', 'No se puede cobrar')->set('approveNow', false)->assertDontSee('Resumen para toda la organización')->set('approveNow', true)->assertSet('summary', 'No se puede cobrar');

    $form->set('approveNow', false)->call('submit')->assertHasNoErrors();
    expect(Blocker::query()->sole()->status)->toBe(BlockerStatus::PendingApproval)->and(recordedActions())->toBe([[BlockerAction::Create, 1]]);
});

test('T2: la casilla no le sale a un miembro ni al corregir', function () {
    lastStep($this, $this->ana)->assertDontSee(APPROVE_NOW);
    correctionForm($this->leader, blocker($this->ana, $this->feature))->call('next')->call('next')->assertSet('step', 3)->assertDontSee(APPROVE_NOW);
});

test('T2: a un miembro que la marca a mano no se le enseña a nadie', function () {
    lastStep($this, $this->ana)->set('approveNow', true)->set('areaId', (string) $this->legal->id)->assertDontSee('Marta')->assertDontSee('Resumen para toda la organización');
});

test('T2: un miembro no aprueba al crear', function (array $data) {
    // Todo en la misma petición: al pintarse, la casilla de quien no puede se quita.
    lastStep($this, $this->ana)->update(
        calls: [['method' => 'submit', 'params' => [], 'path' => '']],
        updates: ['approveNow' => true, 'areaId' => (string) $this->legal->id, 'personId' => (string) $this->marta->id, 'summary' => 'No se puede cobrar', 'deadline' => '2027-01-11', ...$data],
    )->assertForbidden();

    expect(Blocker::query()->count())->toBe(0);
})->with(['con todo' => [[]], 'sin resumen' => [['summary' => '']]]);

test('CA-90: quien deja de liderar con el bloqueo a medias no lo crea aprobado', function () {
    $form = approvingNow($this);
    changeLeader($this->admin, $this->project, $this->marta);

    $form->call('submit')->assertForbidden();
    expect(Blocker::query()->count())->toBe(0);
});

test('CA-90: quien deja de liderar con el bloqueo a medias aún puede enviarlo por aprobar', function (Closure $repaint) {
    $form = approvingNow($this);
    // Sigue en el proyecto, como miembro.
    app(UpdateProject::class)->handle($this->admin, $this->project->id, $this->project->name, app(ProjectTeam::class)->of($this->project), $this->project->name, $this->marta->id, $this->deputy->id, [$this->ana->id, $this->leader->id]);

    $repaint($form)->assertSet('step', 3)->assertDontSee(APPROVE_NOW)->assertSee('Al enviarlo queda por aprobar.')->call('submit')->assertHasNoErrors();
    expect(Blocker::query()->sole()->status)->toBe(BlockerStatus::PendingApproval);
})->with([
    'al volver atrás' => [fn (Testable $form) => $form->call('back', 2)->call('next')],
    'al cambiar algo' => [fn (Testable $form) => $form->set('summary', 'No se puede cobrar')],
]);

test('T2: al crear se comprueba lo mismo que al aprobar', function (Closure $data, string $field, string $problem) {
    $form = approvingNow($this)->set($data->call($this))->call('submit')->assertSet('step', 3)->assertHasErrors($field)->assertSee($problem)->assertSee('No se ha enviado.');

    $form->assertDispatched('focus-field', id: $field);
    expect(Blocker::query()->count())->toBe(0)->and(BlockerEvent::query()->count())->toBe(0);
})->with([
    'sin área' => [fn () => ['areaId' => ''], 'areaId', 'Elige el área que puede responder.'],
    'sin persona' => [fn () => ['personId' => ''], 'personId', 'Elige a quién se le pregunta.'],
    'sin resumen' => [fn () => ['summary' => ' '], 'summary', 'Falta escribir el resumen.'],
    'sin fecha' => [fn () => ['deadline' => ''], 'deadline', 'Pon una fecha límite.'],
    'con la fecha de hoy' => [fn () => ['deadline' => '2026-12-31'], 'deadline', 'La fecha tiene que ser posterior a hoy.'],
    'con una fecha que no existe' => [fn () => ['deadline' => '2027-02-31'], 'deadline', 'fecha'],
    'de otra área' => [fn () => ['personId' => (string) $this->ana->id], 'personId', 'Esa persona no está en esta área.'],
    'sin activar' => [function () {
        $nora = member($this->organization, ['name' => 'Nora'], activated: false);
        $this->legal->people()->attach($nora, ['organization_id' => $this->organization->id]);

        return ['personId' => (string) $nora->id];
    }, 'personId', 'Esa persona no tiene la cuenta activada.'],
]);

test('T2: con algo mal en un paso anterior se vuelve a él, y lo elegido para aprobarlo se conserva', function () {
    approvingNow($this)->set('summary', 'No se puede cobrar')->set('stopped', '')->call('submit')->assertSet('step', 1)->assertHasErrors('stopped')
        ->set('stopped', 'Otra cosa')->call('next')->call('next')->assertSet('approveNow', true)->assertSet('personId', (string) $this->marta->id)->assertSet('summary', 'No se puede cobrar');
});

test('T2: si cambia lo sugerido, cambia lo que nadie ha tocado', function (bool $unchecked) {
    $sales = area($this->organization, 'Ventas', $this->ana);
    $form = lastStep($this, data: ['suggestedAreaId' => '', 'suggestedDeadline' => ''])->set('approveNow', true)->set('approveNow', ! $unchecked);
    $suggest = fn (string $area, string $day, string $stopped) => $form->call('back', 1)->set('stopped', $stopped)->call('next')
        ->set('suggestedAreaId', $area)->set('suggestedDeadline', $day)->call('next')->set('approveNow', true);

    $suggest((string) $this->legal->id, '2027-01-11', 'El cobro')->assertSet('areaId', (string) $this->legal->id)->assertSet('deadline', '2027-01-11')->assertSet('summary', 'El cobro');
    // Lo elegido ya no cambia: la persona es de esa área.
    $form->set('personId', (string) $this->marta->id)->set('deadline', '2027-01-20')->set('summary', '');
    $suggest((string) $sales->id, '2027-01-12', 'Otra cosa')->assertSet('areaId', (string) $this->legal->id)->assertSet('personId', (string) $this->marta->id)
        ->assertSet('deadline', '2027-01-20')->assertSet('summary', '');
})->with(['con la casilla marcada' => false, 'después de desmarcarla' => true]);

test('RNF-02: no se crea aprobado para otra organización', function (string $field) {
    [$south] = orgAdmin('Tienda Sur');
    $nico = member($south, ['name' => 'Nico']);
    $foreign = ['areaId' => area($south, 'Ventas', $nico)->id, 'personId' => $nico->id][$field];

    approvingNow($this)->set($field, (string) $foreign)->set($field === 'areaId' ? ['personId' => (string) $this->marta->id] : [])->assertDontSee('Nico')->call('submit')->assertNotFound();
    expect(Blocker::query()->count())->toBe(0);
})->with(['areaId', 'personId']);

test('T2: lo que se crea ya aprobado deja dos apuntes', function () {
    approvingNow($this)->call('submit');

    expect(recordedActions())->toBe([[BlockerAction::Create, 1], [BlockerAction::Approve, 2]])->and(Blocker::query()->sole()->version)->toBe(2);
});

test('T2: si el segundo apunte no se puede guardar, no se crea nada', function () {
    BlockerEvent::creating(fn (BlockerEvent $event) => $event->action === BlockerAction::Approve ? throw new RuntimeException('No se ha podido guardar') : null);

    try {
        expect(fn () => createApproved($this))->toThrow(RuntimeException::class, 'No se ha podido guardar');
    } finally {
        BlockerEvent::flushEventListeners();
    }

    expect(Blocker::query()->count())->toBe(0)->and(BlockerEvent::query()->count())->toBe(0);
});

test('T2: no se crea si la feature ha cambiado de nombre', function () {
    $form = approvingNow($this);
    $this->feature->update(['name' => 'Cobros']);
    $form->call('submit')->assertStatus(409)->assertContent('La feature ha cambiado de nombre mientras lo mirabas y no se ha creado nada.');
    expect(Blocker::query()->count())->toBe(0);

    $form = approvingNow($this);
    $this->feature->update(['name' => 'Cobros con tarjeta']);
    // Volver a pintar el formulario no lo da por leído.
    $form->set('summary', 'No se puede cobrar')->call('$refresh')->assertDontSee('La feature tiene otro nombre');
    $form->call('showChanges')->assertDispatched('focus-field', id: 'changes-title')
        ->assertSeeInOrder(['No se ha creado nada: la feature ha cambiado de nombre mientras lo mirabas', 'La feature tiene otro nombre', 'Cobros', 'Cobros con tarjeta'])
        ->assertSet('summary', 'No se puede cobrar')->assertSet('personId', (string) $this->marta->id);
    // Ya se ha enseñado: si se vuelve atrás y se llega otra vez al final, no se repite.
    $form->call('back', 2)->call('next')->assertSet('step', 3)->assertDontSee('La feature tiene otro nombre');
    $form->call('submit')->assertHasNoErrors();
    expect(Blocker::query()->sole()->status)->toBe(BlockerStatus::Waiting);
});

test('T2: el nombre nuevo de la feature se enseña antes que los errores', function (array $wrong, string $field, int $step) {
    $form = approvingNow($this)->set($wrong);
    $this->feature->update(['name' => 'Cobros']);
    $form->call('submit')->assertStatus(409)->assertContent('La feature ha cambiado de nombre mientras lo mirabas y no se ha creado nada.');

    $form = approvingNow($this)->set($wrong);
    $this->feature->update(['name' => 'Cobros con tarjeta']);
    $form->call('showChanges')->assertHasNoErrors()->assertSee('La feature tiene otro nombre')->assertSet('step', 3)->assertSet($field, $wrong[$field]);
    $form->call('submit')->assertHasErrors($field)->assertSet('step', $step)->assertSet($field, $wrong[$field]);
    expect(Blocker::query()->count())->toBe(0);
})->with([
    'sin persona' => [['personId' => ''], 'personId', 3],
    'un resumen demasiado largo' => [['summary' => str_repeat('a', 201)], 'summary', 3],
    'una fecha sugerida que ya ha pasado' => [['suggestedDeadline' => '2026-12-01'], 'suggestedDeadline', 2],
    'algo del primer paso' => [['stopped' => ''], 'stopped', 1],
]);

test('CA-90: a quien deja de liderar no se le dice que la feature tiene otro nombre, aunque le falte algo', function () {
    $form = approvingNow($this)->set('personId', '');
    $this->feature->update(['name' => 'Cobros']);
    // Sigue en el proyecto, como miembro.
    app(UpdateProject::class)->handle($this->admin, $this->project->id, $this->project->name, app(ProjectTeam::class)->of($this->project), $this->project->name, $this->marta->id, $this->deputy->id, [$this->ana->id, $this->leader->id]);

    $form->call('submit')->assertForbidden();
});

test('T2: volver a un paso anterior no da por leído el nombre nuevo', function (Closure $wander) {
    $form = approvingNow($this);
    $this->feature->update(['name' => 'Cobros']);
    $wander->call($this, $form);

    $form->assertSet('step', 3)->assertSee('Cobros')->call('submit')->assertStatus(409);
    expect(Blocker::query()->count())->toBe(0);
})->with([
    'al segundo' => [fn ($form) => $form->call('back', 2)->call('next')],
    'al primero' => [fn ($form) => $form->call('back', 1)->call('next')->call('next')],
    'por otra feature' => [fn ($form) => $form->call('back', 1)->set('featureId', (string) feature($this->project, 'Envíos')->id)->call('next')->call('next')
        ->call('back', 1)->set('featureId', (string) $this->feature->id)->call('next')->call('next')],
]);

test('T2: elegir otra feature no se confunde con cambiarle el nombre', function (bool $back) {
    $form = approvingNow($this)->call('back', 1)->set('featureId', (string) feature($this->project, 'Envíos')->id)->call('next')->call('next');
    ! $back || $form->call('back', 1)->set('featureId', (string) $this->feature->id)->call('next')->call('next');

    $form->call('submit')->assertHasNoErrors()->assertRedirect();
    expect(Blocker::query()->sole()->status)->toBe(BlockerStatus::Waiting);
})->with(['otra' => false, 'otra y vuelta a la primera' => true]);

test('T2: sin aprobarlo, que la feature cambie de nombre no impide crearlo', function () {
    $form = lastStep($this);
    $this->feature->update(['name' => 'Cobros']);

    // Con algo mal, sale el error y no el nombre: no se va a hacer público.
    $form->set('suggestedDeadline', '2026-12-01')->call('submit')->assertHasErrors('suggestedDeadline')->assertSet('step', 2);
    $form->set('suggestedDeadline', '')->call('next')->call('submit')->assertHasNoErrors();
    expect(Blocker::query()->sole()->status)->toBe(BlockerStatus::PendingApproval);
});

test('RF-05: repetir el envío de uno que se creó aprobado lleva al mismo', function (Closure $meanwhile) {
    $form = approvingNow($this);
    createApproved($this, $form->get('submissionId'));
    $meanwhile->call($this);

    $form->call('submit')->assertRedirect('/bloqueos/'.Blocker::query()->sole()->id);
    expect(recordedActions())->toHaveCount(2);
})->with([
    'enseguida' => [fn () => null],
    'con otro nombre en la feature' => [fn () => $this->feature->update(['name' => 'Cobros'])],
    'con otro nombre y la fecha ya pasada' => [function () {
        $this->feature->update(['name' => 'Cobros']);
        $this->travelTo('2027-02-01 10:00:00 UTC');
    }],
    'con la fecha ya pasada' => [fn () => $this->travelTo('2027-02-01 10:00:00 UTC')],
]);

test('T2: lo que se ha leído al crear no se cambia desde el navegador', function (string $property, mixed $value) {
    expect(fn () => lastStep($this)->set($property, $value))->toThrow(CannotUpdateLockedPropertyException::class);
})->with([['seenFeatures', []], ['renames', []], ['suggested', []]]);

test('T2: crear aprobado se rechaza entero también sin pasar por la pantalla', function (Closure $attempt, string $refusal) {
    expect(fn () => $attempt->call($this))->toThrow($refusal)->and(Blocker::query()->count())->toBe(0);
})->with([
    'un miembro' => [fn () => createApproved($this, person: $this->ana), AuthorizationException::class],
    'con otro nombre en la feature' => [fn () => createApproved($this, seenFeature: 'Cobros'), ChangedMeanwhile::class],
    'con alguien de otra área' => [fn () => createApproved($this, assignee: $this->ana), ApprovalRejected::class],
    'con alguien de otra organización' => [fn () => createApproved($this, assignee: orgAdmin('Tienda Sur')[1]), ModelNotFoundException::class],
]);

test('T2: crear sin aprobar no mira el nombre de la feature', function () {
    $blocker = app(CreateBlocker::class)->handle($this->ana, $this->project->id, (string) Str::uuid(), newBlocker($this->feature));

    expect($blocker->status)->toBe(BlockerStatus::PendingApproval)->and(recordedActions())->toBe([[BlockerAction::Create, 1]]);
});
