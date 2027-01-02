<?php

// Devolver y descartar un bloqueo, con su motivo (RF-07).

use App\Application\Organizations\ChangedMeanwhile;
use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerStatus;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerEvent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

const DECISIONS = [
    'devolver' => [BlockerAction::Return, BlockerStatus::Returned],
    'descartar' => [BlockerAction::Discard, BlockerStatus::Discarded],
];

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
    $this->url = "/bloqueos/{$this->blocker->id}";
});

/** Los estados desde los que no se devuelve ni se descarta. */
function closedStatuses(): array
{
    return array_values(array_filter(BlockerStatus::cases(), fn (BlockerStatus $status): bool => $status !== BlockerStatus::PendingApproval));
}

test('T4: al devolver y T5: al descartar queda con su motivo, y consta quién y cuándo', function (string $how, string $who) {
    [$action, $status] = DECISIONS[$how];
    $this->travelTo('2027-01-02 09:30:00 UTC');
    turnDown($this->{$who}, $this->blocker, $action, "Falta el precio.\nY la fecha.");

    $now = $this->blocker->refresh();
    $event = BlockerEvent::query()->orderByDesc('id')->firstOrFail();
    expect([$now->status, $now->version, $now->text_version])->toBe([$status, 2, 1])
        ->and(BlockerEvent::query()->count())->toBe(2)
        ->and([$event->blocker_id, $event->actor_id, $event->action, $event->version, $event->reason])
        ->toBe([$this->blocker->id, $this->{$who}->id, $action, 2, "Falta el precio.\nY la fecha."])
        ->and($event->occurred_at->equalTo('2027-01-02 09:30:00 UTC'))->toBeTrue();
})->with(array_keys(DECISIONS))->with(['el líder' => 'leader', 'su suplente' => 'deputy']);

test('RF-07: devolver y descartar lo decide el papel de cada persona en ese momento', function (string $how, Closure $person, string $refusal, string $what = '') {
    $before = everythingBlocked();

    expect(fn () => turnDown($person->call($this), $this->blocker, DECISIONS[$how][0]))->toThrow($refusal, $what)
        ->and(everythingBlocked())->toEqual($before);
})->with(array_keys(DECISIONS))->with([
    'quien lo creó' => [fn () => $this->ana, AuthorizationException::class],
    'quien administra' => [fn () => $this->admin, AuthorizationException::class],
    'quien ya no lidera' => [function () {
        changeLeader($this->admin, $this->project, $this->marta);

        return $this->leader;
    }, AuthorizationException::class],
    'quien es de otra organización' => [fn () => orgAdmin('Tienda Sur')[1], ModelNotFoundException::class, '['.Blocker::class.']'],
]);

test('RF-07: solo se devuelve o se descarta lo que está por aprobar', function (string $how, BlockerStatus $status) {
    putInStatus($this->blocker, $status);
    $before = everythingBlocked();

    expect(fn () => turnDown($this->leader, $this->blocker, DECISIONS[$how][0]))->toThrow(ActionRejected::class);
    asPerson($this, $this->leader)->get($this->url)->assertOk()->assertDontSee("{$this->url}/{$how}");
    $this->followingRedirects()->get("{$this->url}/{$how}")->assertOk()->assertSee('Historial')->assertSee("Está «{$status->label()}» y ya no se puede {$how}.");
    $this->post("{$this->url}/{$how}", ['version' => '1', 'reason' => 'Ya no hace falta'])->assertStatus(409)
        ->assertSee("Está «{$status->label()}» y ya no se puede {$how}.")->assertSee('Ya no hace falta')->assertDontSee('<textarea', false);
    expect(everythingBlocked())->toEqual($before);
})->with(array_keys(DECISIONS))->with(closedStatuses());

test('RF-07: repetir el mismo envío cuenta como uno', function (string $how) {
    [$action] = DECISIONS[$how];
    turnDown($this->leader, $this->blocker, $action, seen: 1);
    $before = everythingBlocked();

    turnDown($this->leader, $this->blocker, $action, seen: 1);
    asPerson($this, $this->leader)->post("{$this->url}/{$how}", ['version' => '1', 'reason' => ' Falta el precio. '])->assertRedirect($this->url);
    expect(everythingBlocked())->toEqual($before)
        ->and(fn () => turnDown($this->leader, $this->blocker, $action, 'Otro motivo', seen: 1))->toThrow(ActionRejected::class)
        ->and(fn () => turnDown($this->deputy, $this->blocker, $action, seen: 1))->toThrow(ActionRejected::class)
        ->and(fn () => turnDown($this->leader, $this->blocker, $action === BlockerAction::Return ? BlockerAction::Discard : BlockerAction::Return, seen: 1))->toThrow(ActionRejected::class)
        ->and(everythingBlocked())->toEqual($before);
})->with(array_keys(DECISIONS));

test('RF-07: un envío repetido no vale si después se ha corregido', function () {
    turnDown($this->leader, $this->blocker, BlockerAction::Return, seen: 1);
    correct($this->ana, $this->blocker, ['context' => 'Ya con el precio.']);

    expect(fn () => turnDown($this->leader, $this->blocker, BlockerAction::Return, seen: 1))->toThrow(ChangedMeanwhile::class)
        ->and($this->blocker->refresh()->status)->toBe(BlockerStatus::PendingApproval);
});

test('RNF-10: si el evento no se puede guardar, no se devuelve ni se descarta', function (string $how) {
    $before = everythingBlocked();
    BlockerEvent::creating(fn () => throw new RuntimeException('No se ha podido guardar'));

    try {
        expect(fn () => turnDown($this->leader, $this->blocker, DECISIONS[$how][0]))->toThrow(RuntimeException::class, 'No se ha podido guardar')
            ->and(everythingBlocked())->toEqual($before);
    } finally {
        BlockerEvent::flushEventListeners();
    }
})->with(array_keys(DECISIONS));

test('T4: el líder lo devuelve desde su página, el equipo ve el motivo y quien lo creó lo corrige', function () {
    asPerson($this, $this->leader)->get($this->url)->assertOk()->assertSee("{$this->url}/devolver");
    $this->get("{$this->url}/devolver")->assertOk()->assertSee('La pantalla de pago')->assertSee('¿Qué tarjetas se admiten?')->assertDontSee('no se puede deshacer')->assertDontSee('autofocus');
    $this->followingRedirects()->post("{$this->url}/devolver", ['version' => '1', 'reason' => "Falta el precio.\r\nY la fecha."])->assertOk()
        ->assertSee('El bloqueo está devuelto. El equipo verá el motivo en el bloqueo.');

    asPerson($this, $this->ana)->get($this->url)->assertOk()
        ->assertSeeInOrder(['Devuelto', 'Por qué se ha devuelto', "Falta el precio.\nY la fecha.", 'Historial', 'Leo lo devolvió', "Falta el precio.\nY la fecha."])
        ->assertSee("{$this->url}/corregir")->assertDontSee('avis');
    correct($this->ana, $this->blocker, ['context' => 'Cuesta un 2 %.']);
    // Ya corregido, el motivo queda solo en el historial.
    $this->get($this->url)->assertDontSee('Por qué se ha')->assertSeeInOrder(['Historial', 'Leo lo devolvió', 'Falta el precio.', 'Ana lo corrigió y quedó por aprobar']);
});

test('T5: antes de descartar se avisa de que es definitivo', function () {
    asPerson($this, $this->leader)->get($this->url)->assertOk()->assertSee("{$this->url}/descartar");
    $this->get("{$this->url}/descartar")->assertOk()->assertSee('Descartarlo es definitivo: no se puede deshacer.')->assertSee('Descartar para siempre');
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::PendingApproval);

    $this->followingRedirects()->post("{$this->url}/descartar", ['version' => '1', 'reason' => 'Ya no se cobrará con tarjeta.'])->assertOk()
        ->assertSee('El bloqueo está descartado. El equipo verá el motivo en el bloqueo.');
    asPerson($this, $this->ana)->get($this->url)->assertSeeInOrder(['Descartado', 'Por qué se ha descartado', 'Ya no se cobrará con tarjeta.', 'Historial', 'Leo lo descartó'])
        ->assertDontSee("{$this->url}/corregir")->assertDontSee('Quien lo apruebe');
});

test('RF-07: sin motivo no se devuelve ni se descarta', function (string $how, mixed $reason, string $problem) {
    asPerson($this, $this->leader)->post("{$this->url}/{$how}", ['version' => '1', 'reason' => $reason])->assertRedirect("{$this->url}/{$how}");
    $page = $this->get("{$this->url}/{$how}")->assertSee($problem)->assertSee('autofocus')->assertSee('aria-describedby="reason-hint reason-error"', false);
    ! is_string($reason) || $reason === '' || $page->assertSee(trim($reason));
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::PendingApproval)->and(BlockerEvent::query()->count())->toBe(1);
})->with(array_keys(DECISIONS))->with([
    'vacío' => ['', 'Escribe el motivo.'],
    'solo espacios' => [" \n ", 'Escribe el motivo.'],
    'una lista' => [['a'], 'Escribe el motivo.'],
    'demasiado largo' => [str_repeat('a', 2001), 'Es demasiado largo: 2000 caracteres como máximo.'],
]);

test('RF-07: si ya se ha decidido, un motivo que no vale tampoco se pierde', function (string $how) {
    turnDown($this->deputy, $this->blocker, BlockerAction::Discard);
    $written = str_repeat('a', 2001);

    asPerson($this, $this->leader)->post("{$this->url}/{$how}", ['version' => '1', 'reason' => $written])->assertStatus(409)
        ->assertSee("Está «Descartado» y ya no se puede {$how}.")->assertSee($written);
})->with(array_keys(DECISIONS));

test('RF-07: si se decide justo después de un motivo que no vale, lo escrito se puede copiar', function (string $how) {
    $written = str_repeat('a', 2001);
    correct($this->ana, $this->blocker, ['context' => 'Lo que ya se había leído.']);
    asPerson($this, $this->leader)->post("{$this->url}/{$how}", ['version' => '2', 'reason' => $written])->assertRedirect("{$this->url}/{$how}");
    turnDown($this->deputy, $this->blocker, BlockerAction::Discard);

    $this->get("{$this->url}/{$how}")->assertOk()
        ->assertSeeInOrder(["Está «Descartado» y ya no se puede {$how}.", 'Qué ha cambiado', 'Sara lo descartó', 'El motivo que habías escrito', $written])
        ->assertDontSee('Lo que ya se había leído.')->assertDontSee('<textarea', false)->assertDontSee('Revisa el motivo.');
    // Solo la primera vez: después ya no hay nada que copiar.
    $this->get("{$this->url}/{$how}")->assertRedirect($this->url)->assertSessionHas('problem', "Está «Descartado» y ya no se puede {$how}.");
})->with(array_keys(DECISIONS));

test('RF-07: lo escrito para un bloqueo no sale en la página de otro', function (string $how) {
    $written = str_repeat('a', 2001);
    $other = blocker($this->ana, $this->feature);
    $send = fn () => asPerson($this, $this->leader)->post("{$this->url}/{$how}", ['version' => '2', 'reason' => $written])->assertRedirect("{$this->url}/{$how}");
    correct($this->ana, $this->blocker, ['context' => 'Otro.']);

    $send();
    $this->get("/bloqueos/{$other->id}/{$how}")->assertOk()->assertSee('name="version" value="1"', false)
        ->assertDontSee($written)->assertDontSee('Revisa el motivo.')->assertDontSee('Es demasiado largo')->assertDontSee('autofocus', false);

    $send();
    turnDown($this->deputy, $other, BlockerAction::Discard);
    $this->get("/bloqueos/{$other->id}/{$how}")->assertRedirect("/bloqueos/{$other->id}");
})->with(array_keys(DECISIONS));

test('RF-07: si se decide justo después de enviarlo sin motivo, se va al bloqueo', function (mixed $reason) {
    asPerson($this, $this->leader)->post("{$this->url}/devolver", ['version' => '1', 'reason' => $reason])->assertRedirect("{$this->url}/devolver");
    turnDown($this->deputy, $this->blocker, BlockerAction::Discard);

    $this->get("{$this->url}/devolver")->assertRedirect($this->url)->assertSessionHas('problem', 'Está «Descartado» y ya no se puede devolver.');
})->with(['vacío' => '', 'solo espacios' => " \n ", 'una lista' => [['a']]]);

test('CA-90: lo escrito no se le enseña a quien ya no puede decidir ni a otra organización', function () {
    $written = str_repeat('a', 2001);
    asPerson($this, $this->leader)->post("{$this->url}/devolver", ['version' => '1', 'reason' => $written])->assertRedirect("{$this->url}/devolver");
    turnDown($this->deputy, $this->blocker, BlockerAction::Discard);
    changeLeader($this->admin, $this->project, $this->marta);
    $this->get("{$this->url}/devolver")->assertForbidden()->assertDontSee($written)->assertDontSee('Sara lo descartó');

    $old = ['_old_input' => ['version' => '1', 'reason' => $written], '_flash' => ['new' => [], 'old' => ['_old_input']]];
    asPerson($this, orgAdmin('Tienda Sur')[1])->withSession($old)->get("{$this->url}/devolver")->assertNotFound()->assertDontSee($written);
});

test('RF-07: un miembro no devuelve ni descarta', function (string $how) {
    asPerson($this, $this->ana)->get($this->url)->assertOk()->assertDontSee("{$this->url}/{$how}");
    $this->get("{$this->url}/{$how}")->assertForbidden();
    // Sin permiso se responde lo mismo, se envíe lo que se envíe.
    $this->post("{$this->url}/{$how}", ['version' => '1', 'reason' => 'Falta el precio.'])->assertForbidden();
    $this->post("{$this->url}/{$how}")->assertForbidden();
    asPerson($this, orgAdmin('Tienda Sur')[1])->get("{$this->url}/{$how}")->assertNotFound();
    $this->post("{$this->url}/{$how}", ['version' => '1', 'reason' => 'Falta el precio.'])->assertNotFound();
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::PendingApproval);
})->with(array_keys(DECISIONS));

test('RF-07: no se devuelve ni se descarta un texto que ha cambiado', function (string $how) {
    correct($this->ana, $this->blocker, ['context' => 'Lo que ya se había leído.']);
    asPerson($this, $this->leader)->get("{$this->url}/{$how}")->assertSee('name="version" value="2"', false);
    correct($this->ana, $this->blocker, ['context' => 'Lo nuevo.']);

    $this->post("{$this->url}/{$how}", ['version' => '2', 'reason' => 'Falta el precio.'])->assertStatus(409)
        ->assertSeeInOrder(["No se ha podido {$how}: ha cambiado mientras lo mirabas.", 'Ana lo corrigió', 'Antes:', 'Lo que ya se había leído.', 'Después:', 'Lo nuevo.', 'Falta el precio.'])
        ->assertDontSee('Cada marca tiene su comisión.')->assertSee('name="version" value="3"', false)
        // El foco no salta al motivo: se pasaría por alto qué ha cambiado.
        ->assertDontSee('autofocus', false);
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::PendingApproval);
    $this->post("{$this->url}/{$how}", ['version' => '3', 'reason' => 'Falta el precio.'])->assertRedirect($this->url);
    expect($this->blocker->refresh()->status)->toBe(DECISIONS[$how][1]);
})->with(array_keys(DECISIONS));

test('RF-07: el cambio se enseña antes que el error del motivo', function (string $how, mixed $written, string $problem) {
    correct($this->ana, $this->blocker, ['context' => 'Lo nuevo.']);

    $page = asPerson($this, $this->leader)->post("{$this->url}/{$how}", ['version' => '1', 'reason' => $written])->assertStatus(409)
        ->assertSeeInOrder(["No se ha podido {$how}: ha cambiado mientras lo mirabas.", 'Ana lo corrigió', 'Lo nuevo.'])
        ->assertDontSee($problem)->assertSee('name="version" value="2"', false);
    ! is_string($written) || $page->assertSee($written);
    $this->post("{$this->url}/{$how}", ['version' => '2', 'reason' => $written])->assertRedirect("{$this->url}/{$how}")->assertSessionHasErrors(['reason' => $problem]);
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::PendingApproval);

    changeLeader($this->admin, $this->project, $this->marta);
    $this->post("{$this->url}/{$how}", ['version' => '1', 'reason' => $written])->assertForbidden()->assertDontSee('Lo nuevo.');
})->with(array_keys(DECISIONS))->with([
    'vacío' => ['', 'Escribe el motivo.'],
    'una lista' => [['a'], 'Escribe el motivo.'],
    'demasiado largo' => [str_repeat('a', 2001), 'Es demasiado largo: 2000 caracteres como máximo.'],
]);

test('RF-07: un error no da por leído lo que ha cambiado entretanto', function () {
    asPerson($this, $this->leader)->post("{$this->url}/devolver", ['version' => '1', 'reason' => ''])->assertRedirect("{$this->url}/devolver");
    correct($this->ana, $this->blocker, ['context' => 'Otro']);
    $this->get("{$this->url}/devolver")->assertSee('name="version" value="1"', false);
    $this->post("{$this->url}/devolver", ['version' => '1', 'reason' => 'Falta el precio.'])->assertStatus(409);
});

test('CA-90: a quien deja de liderar justo al enviarlo no se le enseña qué ha cambiado', function () {
    correct($this->ana, $this->blocker, ['context' => 'Lo nuevo.']);
    // Entre que se rechaza por haber cambiado y se prepara la respuesta.
    $lost = false;
    Event::listen(TransactionRolledBack::class, function () use (&$lost): void {
        if (! $lost) {
            $lost = true;
            changeLeader($this->admin, $this->project, $this->marta);
        }
    });

    asPerson($this, $this->leader)->post("{$this->url}/devolver", ['version' => '1', 'reason' => 'Falta el precio.'])->assertForbidden()->assertDontSee('Lo nuevo.');
    expect($lost)->toBeTrue();
});

test('CA-90: a quien deja de liderar justo al enviarlo no se le enseña qué ha cambiado, aunque el motivo no valga', function (string $how) {
    correct($this->ana, $this->blocker, ['context' => 'Lo nuevo.']);
    asPerson($this, $this->leader);
    // Justo después de leer su papel para este bloqueo, cuando ya se le ha dejado entrar. Otra consulta de papeles anterior no cuenta.
    $lost = $found = false;
    Blocker::retrieved(function () use (&$found): void {
        $found = true;
    });
    DB::listen(function (QueryExecuted $query) use (&$lost, &$found): void {
        if ($found && ! $lost && str_contains($query->sql, 'model_has_roles')) {
            $lost = true;
            changeLeader($this->admin, $this->project, $this->marta);
        }
    });

    $this->post("{$this->url}/{$how}", ['version' => '1', 'reason' => ''])->assertForbidden()->assertDontSee('Lo nuevo.');
    expect($lost)->toBeTrue();
})->with(array_keys(DECISIONS));

test('RF-07: un envío que no dice qué se leyó no vale', function (mixed $version) {
    asPerson($this, $this->leader)->post("{$this->url}/devolver", ['version' => $version, 'reason' => 'Falta el precio.'])->assertStatus(409);
    expect($this->blocker->refresh()->status)->toBe(BlockerStatus::PendingApproval);
})->with([null, '', 'x', [['1']]]);

test('RNF-04: lo que se escribe en el motivo se enseña como texto', function () {
    turnDown($this->leader, $this->blocker, BlockerAction::Return, '<b>Falta</b>');

    asPerson($this, $this->ana)->get($this->url)->assertSee('<b>Falta</b>')->assertDontSee('<b>Falta</b>', false);
});

test('RNF-04: la página para decidir enseña como texto el título y el motivo que no se guardó', function () {
    correct($this->ana, $this->blocker, ['stopped' => '<b>Pago</b>']);
    asPerson($this, $this->leader)->get("{$this->url}/devolver")->assertSee('<b>Pago</b>')->assertDontSee('<b>Pago</b>', false);
    turnDown($this->deputy, $this->blocker, BlockerAction::Discard);

    $this->post("{$this->url}/devolver", ['version' => '2', 'reason' => '<b>Falta</b>'])->assertStatus(409)
        ->assertSeeInOrder(['El motivo que habías escrito', '<b>Falta</b>'])->assertDontSee('<b>Falta</b>', false);
});

test('RNF-04: la base de datos no guarda un motivo de más de 2.000 caracteres', function () {
    turnDown($this->leader, $this->blocker, BlockerAction::Return);
    $row = collect((array) DB::table('blocker_events')->orderByDesc('id')->first())->except('id')->all();
    DB::table('blocker_events')->insert([...$row, 'reason' => str_repeat('ñ', 2000)]);

    expect(fn () => DB::transaction(fn () => DB::table('blocker_events')->insert([...$row, 'reason' => str_repeat('ñ', 2001)])))->toThrow(QueryException::class, 'character varying(2000)');
});

test('RF-18: la base de datos pide el motivo al devolver y al descartar, y solo entonces', function (array $data, string $constraint) {
    $row = ['organization_id' => $this->organization->id, 'blocker_id' => $this->blocker->id, 'actor_id' => $this->leader->id, 'occurred_at' => now(), 'action' => 'returned', 'version' => 2, 'reason' => 'Falta algo'];
    DB::table('blocker_events')->insert([$row, [...$row, 'action' => 'discarded']]);

    expect(fn () => DB::transaction(fn () => DB::table('blocker_events')->insert([...$row, ...$data])))->toThrow(QueryException::class, $constraint);
})->with([
    'devolver sin motivo' => [['reason' => null], 'blocker_events_reason_check'],
    'descartar sin motivo' => [['action' => 'discarded', 'reason' => null], 'blocker_events_reason_check'],
    'con el motivo en blanco' => [['reason' => ' '], 'blocker_events_reason_check'],
    'al corregir' => [['action' => 'corrected'], 'blocker_events_reason_check'],
    'en la primera versión' => [['version' => 1], 'blocker_events_version_check'],
]);

test('RF-18: la migración de los motivos se deshace solo si no se pierde ninguno', function () {
    approve($this->leader, $this->blocker, newApproval($this->legal, $this->marta));
    reasonsMigration()->down();
    reasonsMigration()->up();
    turnDown($this->leader, blocker($this->ana, $this->feature), BlockerAction::Return);

    expect(fn () => reasonsMigration()->down())->toThrow(RuntimeException::class, 'No se puede deshacer')
        ->and(BlockerEvent::query()->whereNotNull('reason')->count())->toBe(1);
});
