<?php

// Lo que pasa cuando dos personas deciden a la vez sobre el mismo bloqueo, y una lo devuelve o lo descarta (RF-07).

use App\Application\Access\ActivateAccount;
use App\Application\Organizations\ChangedMeanwhile;
use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerStatus;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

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
    $this->blocker = blocker($this->ana, feature($this->project));
    $this->down = fn ($person, BlockerAction $action): Closure => fn () => turnDown($person, $this->blocker, $action, seen: 1);
    $this->approve = fn ($person): Closure => fn () => approve($person, $this->blocker, newApproval($this->legal, $this->marta), seen: 1, seenFeature: 'Pago con tarjeta');
    $this->correct = fn () => correct($this->ana, $this->blocker, ['context' => 'Otro'], seen: 1);
});

afterEach(function () {
    DB::connection('second')->rollBack();
    DB::purge('second');
});

/** @param list<string> $actions Lo que ha quedado apuntado, y nada más. */
function expectOnly(object $test, BlockerStatus $status, array $actions): void
{
    expect($test->blocker->refresh()->status)->toBe($status)->and(DB::table('blocker_events')->orderBy('id')->pluck('action')->all())->toBe($actions);
}

test('RF-07: lo que decide otra persona a la vez no se pisa', function (BlockerAction $action, BlockerStatus $status) {
    oneAfterTheOther(($this->down)($this->leader, $action), ($this->approve)($this->deputy), ActionRejected::class);

    expectOnly($this, $status, ['created', $action->value]);
})->with([[BlockerAction::Return, BlockerStatus::Returned], [BlockerAction::Discard, BlockerStatus::Discarded]]);

test('CA-22: si va primero la aprobación, no se devuelve ni se descarta', function (BlockerAction $action) {
    oneAfterTheOther(($this->approve)($this->deputy), ($this->down)($this->leader, $action), ActionRejected::class);

    expectOnly($this, BlockerStatus::Waiting, ['created', 'approved']);
})->with([BlockerAction::Return, BlockerAction::Discard]);

test('RF-07: de devolver y descartar a la vez solo vale lo primero', function () {
    oneAfterTheOther(($this->down)($this->leader, BlockerAction::Discard), ($this->down)($this->deputy, BlockerAction::Return), ActionRejected::class);

    expectOnly($this, BlockerStatus::Discarded, ['created', 'discarded']);
});

test('RF-07: el mismo envío dos veces a la vez cuenta como uno', function (BlockerAction $action) {
    oneAfterTheOther(($this->down)($this->leader, $action), ($this->down)($this->leader, $action));

    expectOnly($this, $action->destination(), ['created', $action->value]);
})->with([BlockerAction::Return, BlockerAction::Discard]);

test('RF-07: si otra persona lo corrige a la vez y va primero, no se devuelve ni se descarta', function (BlockerAction $action) {
    oneAfterTheOther($this->correct, ($this->down)($this->leader, $action), ChangedMeanwhile::class);

    expectOnly($this, BlockerStatus::PendingApproval, ['created', 'corrected']);
})->with([BlockerAction::Return, BlockerAction::Discard]);

test('CA-79: si se devuelve a la vez que otra persona lo corrige y va primero, la corrección no lo pisa', function () {
    oneAfterTheOther(($this->down)($this->leader, BlockerAction::Return), $this->correct, ChangedMeanwhile::class);

    expectOnly($this, BlockerStatus::Returned, ['created', 'returned']);
});

test('T5: si se descarta a la vez que otra persona lo corrige y va primero, la corrección se rechaza', function () {
    oneAfterTheOther(($this->down)($this->leader, BlockerAction::Discard), $this->correct, ActionRejected::class);

    expectOnly($this, BlockerStatus::Discarded, ['created', 'discarded']);
});

test('CA-90: quien deja de liderar a la vez que lo devuelve o lo descarta no lo hace', function (BlockerAction $action) {
    oneAfterTheOther(fn () => changeLeader($this->admin, $this->project, $this->marta), ($this->down)($this->leader, $action), AuthorizationException::class);

    expectOnly($this, BlockerStatus::PendingApproval, ['created']);
})->with([BlockerAction::Return, BlockerAction::Discard]);

test('RF-04: lo que se decide con la sesión anterior mientras se recupera la cuenta no se guarda', function (BlockerAction $action) {
    $link = linkFor($this->leader, $this->admin);

    oneAfterTheOther(fn () => app(ActivateAccount::class)->handle(secretOf($link), 'otra-contraseña-de-prueba'), ($this->down)($this->leader, $action), AuthorizationException::class);
    expectOnly($this, BlockerStatus::PendingApproval, ['created']);
})->with([BlockerAction::Return, BlockerAction::Discard]);

// Con otro orden, dos peticiones podrían esperarse la una a la otra (ADR 0003).
test('RF-07: la fila de quien decide se toma antes que la del bloqueo', function () {
    expect(tablesTaken(($this->down)($this->leader, BlockerAction::Return)))->toBe(['people', 'blockers']);
});

// Las de arriba notan que quien llega después lea algo antes de esperar. Esta, que quien llega primero no tome lo que lee:
// ahí, la otra persona llega cuando ya está todo escrito.
test('RF-07: lo que se comprueba al devolver se lee con su fila ya tomada, y no se suelta hasta guardar', function (Closure $attempt, string $sql) {
    expect(heldDuring(fn (Connection $second) => $attempt->call($this, $second), $sql, ($this->down)($this->leader, BlockerAction::Return)))->toBeTrue();
    expectOnly($this, BlockerStatus::Returned, ['created', 'returned']);
})->with([
    'el bloqueo, al mirar el permiso' => [fn ($second) => $second->table('blockers')->where('id', $this->blocker->id)->sharedLock()->first(), '"model_has_roles"'],
    'quien lo devuelve, al mirar su permiso' => [fn ($second) => $second->table('people')->where('id', $this->leader->id)->update(['name' => 'Otra']), '"model_has_roles"'],
    'quien lo devuelve, al guardar' => [fn ($second) => $second->table('people')->where('id', $this->leader->id)->update(['name' => 'Otra']), 'insert into "blocker_events"'],
]);
