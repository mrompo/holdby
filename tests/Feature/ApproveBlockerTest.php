<?php

// Aprobar un bloqueo: qué se guarda, qué consta en el historial y qué se rechaza (RF-06).

use App\Application\Organizations\ChangedMeanwhile;
use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\ApprovalProblem;
use App\Domain\Blockers\ApprovalRejected;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerStatus;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerEvent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$this->organization, $this->admin] = orgAdmin();
    $this->leader = member($this->organization, ['name' => 'Leo']);
    $this->deputy = member($this->organization, ['name' => 'Sara']);
    $this->ana = member($this->organization, ['name' => 'Ana']);
    $this->marta = member($this->organization, ['name' => 'Marta']);
    $this->legal = area($this->organization, 'Legal', $this->marta);
    $this->project = project($this->admin, $this->leader, $this->deputy, [$this->ana]);
    $this->feature = feature($this->project);
    $this->blocker = blocker($this->ana, $this->feature);
    $this->approval = newApproval($this->legal, $this->marta);
});

test('CA-02: al aprobarlo queda esperando a esa persona hasta esa fecha, y consta quién y cuándo', function (string $who) {
    $this->travelTo('2027-01-02 09:30:00 UTC');
    approve($this->{$who}, $this->blocker, $this->approval);

    $now = $this->blocker->refresh();
    expect([$now->status, $now->area_id, $now->assignee_id, $now->summary, $now->deadline?->format('Y-m-d')])
        ->toBe([BlockerStatus::Waiting, $this->legal->id, $this->marta->id, 'No se puede cobrar con tarjeta', '2027-01-11'])
        // Lo que dice no ha cambiado: quien responde lee lo mismo.
        ->and([$now->version, $now->text_version])->toBe([2, 1]);

    $event = BlockerEvent::query()->orderByDesc('id')->firstOrFail();
    expect(BlockerEvent::query()->count())->toBe(2)
        ->and([$event->blocker_id, $event->actor_id, $event->action, $event->version, $event->what_changed])
        ->toBe([$this->blocker->id, $this->{$who}->id, BlockerAction::Approve, 2, null])
        ->and([$event->area_id, $event->assignee_id, $event->summary, $event->deadline?->format('Y-m-d')])
        ->toBe([$this->legal->id, $this->marta->id, 'No se puede cobrar con tarjeta', '2027-01-11'])
        ->and($event->occurred_at->equalTo('2027-01-02 09:30:00 UTC'))->toBeTrue();
})->with(['el líder' => 'leader', 'su suplente' => 'deputy']);

test('CA-02: lo sugerido no cambia al decidir otra cosa', function () {
    $design = area($this->organization, 'Diseño');
    correct($this->ana, $this->blocker, ['suggestedAreaId' => $design->id, 'suggestedDeadline' => new DateTimeImmutable('2027-02-01')]);
    approve($this->leader, $this->blocker, $this->approval);

    $now = $this->blocker->refresh();
    expect([$now->suggested_area_id, $now->suggested_deadline?->format('Y-m-d'), $now->area_id])->toBe([$design->id, '2027-02-01', $this->legal->id]);
});

test('CA-03: quién aprueba lo decide su papel en ese momento', function (Closure $person) {
    $before = everythingBlocked();

    expect(fn () => approve($person->call($this), $this->blocker, $this->approval))->toThrow(AuthorizationException::class)
        ->and(everythingBlocked())->toEqual($before);
})->with([
    'quien lo creó' => [fn () => $this->ana],
    'quien administra' => [fn () => $this->admin],
    'la persona a la que se preguntaría' => [fn () => $this->marta],
    'quien lidera otro proyecto' => [fn () => tap(member($this->organization), fn ($person) => project($this->admin, $person, name: 'Otro'))],
]);

test('CA-03: a quien no puede aprobar no se le dice nada de lo que ha enviado', function () {
    [, $foreign] = orgAdmin('Tienda Sur');

    // Con una persona que no existe en la organización, sigue siendo un 403.
    expect(fn () => approve($this->ana, $this->blocker, newApproval($this->legal, $foreign)))->toThrow(AuthorizationException::class)
        // Lo que no existe para quien es de otra organización es el bloqueo, no solo su proyecto.
        ->and(fn () => approve($foreign, $this->blocker, $this->approval))->toThrow(ModelNotFoundException::class, '['.Blocker::class.']');
});

test('CA-90: el líder nuevo aprueba lo que estaba por aprobar, y el anterior ya no', function () {
    $nora = member($this->organization, ['name' => 'Nora']);
    changeLeader($this->admin, $this->project, $nora);

    expect(fn () => approve($this->leader, $this->blocker, $this->approval))->toThrow(AuthorizationException::class);
    approve($nora, $this->blocker, $this->approval);
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::Waiting);
});

test('RF-06: la persona tiene que ser del área elegida y tener la cuenta activada', function (Closure $choose, ApprovalProblem $problem) {
    [$area, $person] = $choose->call($this);
    $before = everythingBlocked();

    try {
        approve($this->leader, $this->blocker, newApproval($area, $person));
    } catch (ApprovalRejected $rejected) {
    }

    expect($rejected->problems ?? [])->toBe(['personId' => $problem])->and(everythingBlocked())->toEqual($before);
})->with([
    'de otra área' => [fn () => [area($this->organization, 'Diseño', $this->ana), $this->marta], ApprovalProblem::PersonOutsideArea],
    'sin área' => [fn () => [$this->legal, $this->ana], ApprovalProblem::PersonOutsideArea],
    'sin activar' => [fn () => [$this->legal, tap(member($this->organization, activated: false), fn ($person) => $this->legal->people()->attach($person, ['organization_id' => $this->organization->id]))], ApprovalProblem::PersonNotActivated],
]);

test('RNF-02: no se aprueba con un área ni una persona de otra organización', function () {
    [$south] = orgAdmin('Tienda Sur');
    $nico = member($south);
    $sales = area($south, 'Ventas', $nico);
    $before = everythingBlocked();

    expect(fn () => approve($this->leader, $this->blocker, newApproval($this->legal, $nico)))->toThrow(ModelNotFoundException::class)
        ->and(fn () => approve($this->leader, $this->blocker, newApproval($sales, $this->marta)))->toThrow(ModelNotFoundException::class)
        ->and(everythingBlocked())->toEqual($before);
});

test('T3: solo se aprueba lo que está por aprobar', function (BlockerStatus $status) {
    putInStatus($this->blocker, $status);
    $before = everythingBlocked();

    expect(fn () => approve($this->leader, $this->blocker, $this->approval))->toThrow(ActionRejected::class)
        ->and(everythingBlocked())->toEqual($before);
})->with(array_values(array_filter(BlockerStatus::cases(), fn (BlockerStatus $status): bool => $status !== BlockerStatus::PendingApproval)));

test('CA-82: no se aprueba un texto que ha cambiado', function (array $data) {
    correct($this->ana, $this->blocker, $data);
    $before = everythingBlocked();

    expect(fn () => approve($this->leader, $this->blocker, $this->approval, seen: 1))->toThrow(ChangedMeanwhile::class)
        ->and(everythingBlocked())->toEqual($before);
})->with([
    'el texto' => [['context' => 'Otro']],
    'solo lo sugerido' => [['suggestedDeadline' => new DateTimeImmutable('2027-02-01')]],
]);

test('RF-06: no se aprueba si la feature ha cambiado de nombre', function () {
    $this->feature->update(['name' => 'Cobros']);
    $before = everythingBlocked();

    expect(fn () => approve($this->leader, $this->blocker, $this->approval, seenFeature: 'Pago con tarjeta'))->toThrow(ChangedMeanwhile::class)
        ->and(everythingBlocked())->toEqual($before);
    approve($this->leader, $this->blocker, $this->approval, seenFeature: 'Cobros');
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::Waiting);
});

test('RF-06: repetir una aprobación que ya se guardó no la apunta otra vez ni la rechaza', function () {
    approve($this->leader, $this->blocker, $this->approval, seen: 1);
    $before = everythingBlocked();
    approve($this->leader, $this->blocker, $this->approval, seen: 1);

    expect(everythingBlocked())->toEqual($before);
});

test('CA-22: una aprobación que no es la misma no se da por guardada', function (string $who, array $data) {
    $nora = member($this->organization, ['name' => 'Nora']);
    $other = area($this->organization, 'Privacidad', $this->marta);
    $this->legal->people()->attach($nora, ['organization_id' => $this->organization->id]);
    approve($this->leader, $this->blocker, $this->approval, seen: 1);
    $data = array_map(fn (mixed $value): mixed => match ($value) {
        'Nora' => $nora->id, 'Privacidad' => $other->id, default => $value
    }, $data);
    $before = everythingBlocked();

    expect(fn () => approve($this->{$who}, $this->blocker, newApproval($this->legal, $this->marta, $data), seen: 1))->toThrow(ActionRejected::class)
        ->and(everythingBlocked())->toEqual($before);
})->with([
    'la misma, de otra persona' => ['deputy', []],
    'otra persona elegida' => ['leader', ['personId' => 'Nora']],
    'otra área' => ['leader', ['areaId' => 'Privacidad']],
    'otro resumen' => ['leader', ['summary' => 'Otro']],
    'otra fecha' => ['leader', ['deadline' => new DateTimeImmutable('2027-01-12')]],
]);

test('RNF-10: si el evento no se puede guardar, el bloqueo sigue por aprobar', function () {
    $before = everythingBlocked();
    BlockerEvent::creating(fn () => throw new RuntimeException('No se ha podido guardar'));

    try {
        expect(fn () => approve($this->leader, $this->blocker, $this->approval))->toThrow(RuntimeException::class, 'No se ha podido guardar')
            ->and(everythingBlocked())->toEqual($before);
    } finally {
        BlockerEvent::flushEventListeners();
    }
});

test('CA-02: la base de datos no espera sin saber a quién ni hasta cuándo', function (string $column) {
    approve($this->leader, $this->blocker, $this->approval);

    expect(fn () => DB::transaction(fn () => DB::table('blockers')->update([$column => null])))->toThrow(QueryException::class, 'blockers_waiting_check');
})->with(['area_id', 'assignee_id', 'summary', 'deadline']);

test('RF-18: la base de datos no guarda una aprobación a medias en el historial', function (array $data, string $constraint) {
    $row = [
        'organization_id' => $this->organization->id, 'blocker_id' => $this->blocker->id, 'actor_id' => $this->leader->id, 'occurred_at' => now(),
        'action' => 'approved', 'version' => 2, 'area_id' => $this->legal->id, 'assignee_id' => $this->marta->id, 'summary' => 'Resumen', 'deadline' => '2027-01-11',
    ];
    // Entera sí entra: lo que se rechaza es lo que le falta.
    DB::table('blocker_events')->insert($row);

    expect(fn () => DB::transaction(fn () => DB::table('blocker_events')->insert([...$row, ...$data])))->toThrow(QueryException::class, $constraint);
})->with([
    'sin área' => [['area_id' => null], 'blocker_events_approval_check'],
    'sin persona' => [['assignee_id' => null], 'blocker_events_approval_check'],
    'sin resumen' => [['summary' => null], 'blocker_events_approval_check'],
    'sin fecha' => [['deadline' => null], 'blocker_events_approval_check'],
    'con el resumen en blanco' => [['summary' => ' '], 'blocker_events_summary_check'],
    'en la primera versión' => [['version' => 1], 'blocker_events_version_check'],
    'al crearlo' => [['action' => 'created', 'version' => 1], 'blocker_events_approval_check'],
]);

test('RNF-04: la base de datos no guarda un resumen de más de 200 caracteres', function (string $table) {
    approve($this->leader, $this->blocker, $this->approval);
    $row = collect((array) DB::table($table)->orderByDesc('id')->first())->except('id')->all();
    // El historial no se puede cambiar: se apunta otra.
    $save = fn (int $length) => $table === 'blockers'
        ? DB::table($table)->update(['summary' => str_repeat('ñ', $length)])
        : DB::table($table)->insert([...$row, 'summary' => str_repeat('ñ', $length)]);
    $save(200);

    expect(fn () => DB::transaction(fn () => $save(201)))->toThrow(QueryException::class, 'character varying(200)');
})->with(['blockers', 'blocker_events']);

test('RNF-02: la base de datos no pregunta a otra organización', function (string $table, string $column) {
    approve($this->leader, $this->blocker, $this->approval);
    [$south, $nico] = orgAdmin('Tienda Sur');
    $foreign = ['area_id' => area($south, 'Ventas')->id, 'assignee_id' => $nico->id][$column];
    $row = collect((array) DB::table($table)->orderByDesc('id')->first())->except('id')->all();

    expect(fn () => DB::transaction(fn () => $table === 'blockers'
        ? DB::table($table)->update([$column => $foreign])
        : DB::table($table)->insert([...$row, $column => $foreign])))->toThrow(QueryException::class, "{$table}_".str_replace('_id', '', $column).'_foreign');
})->with(['blockers', 'blocker_events'])->with(['area_id', 'assignee_id']);

test('RF-18: la migración de las aprobaciones se deshace solo si no se pierde ninguna', function () {
    $before = DB::table('blockers')->count();
    reasonsMigration()->down();
    approvalsMigration()->down();
    approvalsMigration()->up();
    reasonsMigration()->up();
    expect(DB::table('blockers')->count())->toBe($before);
    approve($this->leader, $this->blocker, $this->approval);

    expect(fn () => approvalsMigration()->down())->toThrow(RuntimeException::class, 'No se puede deshacer')
        ->and($this->blocker->refresh()->assignee_id)->toBe($this->marta->id);
});
