<?php

// Lo que pasa cuando alguien cambia algo de un bloqueo a la vez que se aprueba (RF-06).

use App\Application\Access\ActivateAccount;
use App\Application\Features\UpdateFeature;
use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Organizations\DeactivatePerson;
use App\Application\Organizations\SetPersonAreas;
use App\Application\Projects\UpdateProject;
use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\ApprovalRejected;
use App\Domain\Blockers\BlockerStatus;
use App\Domain\Features\FeatureDetails;
use App\Infrastructure\Projects\ProjectTeam;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';
require_once __DIR__.'/../Connections.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    secondConnection();
    [$this->organization, $this->admin] = orgAdmin();
    $this->marta = member($this->organization, ['name' => 'Marta']);
    [$this->leader, $this->deputy, $this->ana] = [member($this->organization), member($this->organization), member($this->organization)];
    $this->legal = area($this->organization, 'Legal', $this->marta);
    $this->project = project($this->admin, $this->leader, $this->deputy, [$this->ana]);
    $this->feature = feature($this->project);
    $this->blocker = blocker($this->ana, $this->feature);
    $this->approval = newApproval($this->legal, $this->marta);
    $this->approve = fn ($person = null): Closure => fn () => approve($person ?? $this->leader, $this->blocker, $this->approval, seen: 1, seenFeature: 'Pago con tarjeta');
    $this->rename = fn () => app(UpdateFeature::class)->handle($this->ana, $this->feature->id, $this->feature->details(), new FeatureDetails('Cobros', null, ''));
    $this->leaveArea = fn () => app(SetPersonAreas::class)->handle($this->admin, $this->marta->id, [$this->legal->id], []);
    $this->deactivate = fn () => app(DeactivatePerson::class)->handle($this->admin, $this->marta->id);
});

afterEach(function () {
    DB::connection('second')->rollBack();
    DB::purge('second');
});

/** El bloqueo sigue por aprobar, con esos eventos. */
function expectStillPending(object $test, int $events = 1): void
{
    expect([$test->blocker->refresh()->status, $test->blocker->assignee_id])->toBe([BlockerStatus::PendingApproval, null])
        ->and(DB::table('blocker_events')->count())->toBe($events);
}

test('CA-22: de dos aprobaciones a la vez solo vale la primera', function () {
    oneAfterTheOther(($this->approve)($this->leader), ($this->approve)($this->deputy), ActionRejected::class);

    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::Waiting)
        ->and(DB::table('blocker_events')->where('action', 'approved')->pluck('actor_id')->all())->toBe([$this->leader->id]);
});

test('RF-06: el mismo envío dos veces a la vez cuenta como uno', function () {
    oneAfterTheOther(($this->approve)(), ($this->approve)());

    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::Waiting)->and(DB::table('blocker_events')->count())->toBe(2);
});

test('CA-82: si otra persona lo corrige a la vez y va primero, no se aprueba', function () {
    oneAfterTheOther(fn () => correct($this->ana, $this->blocker, ['context' => 'Otro'], seen: 1), ($this->approve)(), ChangedMeanwhile::class);

    expectStillPending($this, events: 2);
});

test('CA-79: si se aprueba a la vez que otra persona lo corrige y va primero, la corrección no se guarda', function () {
    oneAfterTheOther(($this->approve)(), fn () => correct($this->ana, $this->blocker, ['context' => 'Otro'], seen: 1), ActionRejected::class);

    expect([$this->blocker->refresh()->status, $this->blocker->context])->toBe([BlockerStatus::Waiting, 'Cada marca tiene su comisión.']);
});

test('RF-06: no se aprueba a quien se está desactivando o quitando del área', function (string $how) {
    oneAfterTheOther($this->{$how}, ($this->approve)(), ApprovalRejected::class);

    expectStillPending($this);
})->with(['deactivate', 'leaveArea']);

test('RF-06: el nombre aprobado es el que vio el líder', function () {
    oneAfterTheOther($this->rename, ($this->approve)(), ChangedMeanwhile::class);

    expectStillPending($this);
});

test('CA-90: quien deja de liderar a la vez que aprueba no aprueba nada', function () {
    oneAfterTheOther(fn () => changeLeader($this->admin, $this->project, $this->marta), ($this->approve)(), AuthorizationException::class);

    expectStillPending($this);
});

test('RF-04: lo que se aprueba con la sesión anterior mientras se recupera la cuenta no se guarda', function () {
    $link = linkFor($this->leader, $this->admin);

    oneAfterTheOther(fn () => app(ActivateAccount::class)->handle(secretOf($link), 'otra-contraseña-de-prueba'), ($this->approve)(), AuthorizationException::class);
    expectStillPending($this);
});

// Las de arriba notan que quien llega después lea algo antes de esperar. Esta, que quien llega primero no tome lo que lee:
// ahí, la otra persona llega cuando ya está todo escrito.
test('RF-06: lo que se comprueba al aprobar se lee con su fila ya tomada, y no se suelta hasta guardar', function (Closure $attempt, string $sql) {
    expect(heldDuring(fn (Connection $second) => $attempt->call($this, $second), $sql, ($this->approve)()))->toBeTrue()
        ->and($this->blocker->refresh()->status)->toBe(BlockerStatus::Waiting);
})->with([
    'la persona elegida, al mirar su área' => [fn ($second) => $second->table('people')->where('id', $this->marta->id)->update(['name' => 'Otra']), '"area_person"'],
    'la persona elegida, al guardar' => [fn ($second) => $second->table('people')->where('id', $this->marta->id)->update(['name' => 'Otra']), 'insert into "blocker_events"'],
    'quien aprueba, al mirar su permiso' => [fn ($second) => $second->table('people')->where('id', $this->leader->id)->update(['name' => 'Otra']), '"model_has_roles"'],
    'el bloqueo, al mirar el permiso' => [fn ($second) => $second->table('blockers')->where('id', $this->blocker->id)->sharedLock()->first(), '"model_has_roles"'],
    'la feature, al mirar su nombre' => [fn ($second) => $second->table('features')->where('id', $this->feature->id)->update(['name' => 'Cobros']), 'from "features"'],
    'la feature, al guardar' => [fn ($second) => $second->table('features')->where('id', $this->feature->id)->update(['name' => 'Cobros']), 'insert into "blocker_events"'],
    // Antes de guardar: después ya la sujeta la clave ajena del bloqueo, y no se vería si falta.
    'el área, al mirar quién está en ella' => [fn ($second) => $second->table('areas')->where('id', $this->legal->id)->delete(), '"area_person"'],
]);

test('RF-06: dos líderes que aprueban bloqueos distintos para la misma persona no se esperan', function () {
    $other = blocker($this->ana, $this->feature);
    $second = secondConnection();
    withoutWaiting(DB::connection());
    $second->beginTransaction();
    DB::setDefaultConnection('second');
    ($this->approve)($this->leader)();
    DB::setDefaultConnection('pgsql');
    approve($this->deputy, $other, $this->approval);
    $second->commit();

    expect([$this->blocker->refresh()->status, $other->refresh()->status])->toBe([BlockerStatus::Waiting, BlockerStatus::Waiting]);
});

// Con otro orden, dos peticiones podrían esperarse la una a la otra (ADR 0003).
test('RF-06: las filas se toman en su orden: personas, bloqueo, feature y área', function () {
    expect(tablesTaken(($this->approve)()))->toBe(['people', 'blockers', 'features', 'areas'])
        ->and(tablesTaken(fn () => createApproved($this)))->toBe(['people', 'features', 'areas']);
});

// Desactivar y cambiar áreas toman a las personas por su identificador: en otro orden, las dos peticiones se esperarían.
test('RF-06: quien aprueba y la persona elegida se toman por su identificador, en una sola consulta', function (string $leader, string $assignee) {
    changeLeader($this->admin, $this->project, $this->{$leader});
    $this->legal->people()->syncWithPivotValues([$this->{$assignee}->id], ['organization_id' => $this->organization->id]);
    $locks = [];
    DB::listen(function ($query) use (&$locks): void {
        if (str_contains($query->sql, 'from "people"') && str_ends_with($query->sql, 'for share')) {
            $locks[] = $query->sql;
        }
    });
    approve($this->{$leader}, $this->blocker, newApproval($this->legal, $this->{$assignee}));

    expect($locks)->toHaveCount(1)->and($locks[0])->toContain('order by "id" asc for share');
})->with([['marta', 'ana'], ['ana', 'marta']]);

test('T2: no se crea aprobado para quien se está desactivando o quitando del área, ni con otro nombre en la feature', function (string $how, string $refusal) {
    oneAfterTheOther($this->{$how}, fn () => createApproved($this), $refusal);

    // Solo está el que había.
    expectStillPending($this);
    expect(DB::table('blockers')->count())->toBe(1);
})->with([['deactivate', ApprovalRejected::class], ['leaveArea', ApprovalRejected::class], ['rename', ChangedMeanwhile::class]]);

test('CA-90 y RF-04: quien deja de liderar o recupera su cuenta a la vez no crea nada aprobado', function (string $how) {
    $link = linkFor($this->leader, $this->admin);
    $first = [
        // Sigue en el proyecto, como miembro: aún puede crear, pero no aprobar.
        'deja de liderar' => fn () => app(UpdateProject::class)->handle($this->admin, $this->project->id, $this->project->name, app(ProjectTeam::class)->of($this->project), $this->project->name, $this->marta->id, $this->deputy->id, [$this->ana->id, $this->leader->id]),
        'recupera su cuenta' => fn () => app(ActivateAccount::class)->handle(secretOf($link), 'otra-contraseña-de-prueba'),
    ][$how];

    oneAfterTheOther($first, fn () => createApproved($this), AuthorizationException::class);
    expectStillPending($this);
    expect(DB::table('blockers')->count())->toBe(1);
})->with(['deja de liderar', 'recupera su cuenta']);

test('T2: el mismo envío dos veces a la vez crea uno solo, ya aprobado', function () {
    $sent = (string) Str::uuid();
    oneAfterTheOther(fn () => createApproved($this, $sent), fn () => createApproved($this, $sent));

    expect(DB::table('blockers')->where('status', 'waiting')->count())->toBe(1)->and(DB::table('blocker_events')->count())->toBe(3);
});

test('T2: al crear aprobado, lo que se comprueba se lee con su fila ya tomada, y no se suelta hasta guardar', function (Closure $attempt, string $sql) {
    expect(heldDuring(fn (Connection $second) => $attempt->call($this, $second), $sql, fn () => createApproved($this)))->toBeTrue();
})->with([
    'la persona elegida, al mirar su área' => [fn ($second) => $second->table('people')->where('id', $this->marta->id)->update(['name' => 'Otra']), '"area_person"'],
    'la feature, al guardar' => [fn ($second) => $second->table('features')->where('id', $this->feature->id)->update(['name' => 'Cobros']), 'insert into "blockers"'],
]);
