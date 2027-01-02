<?php

// Lo que pasa cuando dos peticiones tocan a la vez los bloqueos y las features (RF-03, RF-05).

use App\Application\Features\CreateFeature;
use App\Application\Features\UpdateFeature;
use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Organizations\DeactivatePerson;
use App\Application\Organizations\NameTaken;
use App\Application\Projects\UpdateProject;
use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\BlockerStatus;
use App\Domain\Features\FeatureDetails;
use App\Domain\Projects\Team;
use App\Infrastructure\Blockers\Blocker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';
require_once __DIR__.'/../Connections.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$this->organization, $this->admin] = orgAdmin();
    [$this->leader, $this->ana] = [member($this->organization), member($this->organization)];
    $this->project = project($this->admin, $this->leader, members: [$this->ana]);
    $this->feature = feature($this->project);
});

afterEach(function () {
    DB::connection('second')->rollBack();
    DB::purge('second');
});

const SUBMISSION = '0b7f0f0e-6f7e-4b5c-9f3a-2f6f1f0c1a11';

test('RF-05: enviarlo dos veces a la vez crea uno solo', function () {
    $second = secondConnection();
    withoutWaiting(DB::connection());
    $second->beginTransaction();
    DB::setDefaultConnection('second');
    $first = blocker($this->ana, $this->feature, submissionId: SUBMISSION);
    DB::setDefaultConnection('pgsql');

    // El segundo espera a saber si el primero se queda.
    expect(fn () => blocker($this->ana, $this->feature, submissionId: SUBMISSION))->toThrow(QueryException::class, 'lock timeout');
    $second->commit();
    $repeated = blocker($this->ana, $this->feature, submissionId: SUBMISSION);

    expect($repeated->id)->toBe($first->id)->and($repeated->wasRecentlyCreated)->toBeFalse()
        ->and(Blocker::query()->count())->toBe(1)
        ->and(DB::table('blocker_events')->count())->toBe(1)
        ->and(DB::table('blocker_options')->count())->toBe(2);
});

test('RF-05: quien deja el proyecto o pierde la cuenta a la vez que envía no crea nada', function (string $how) {
    $leave = $how === 'deja el proyecto'
        ? fn () => app(UpdateProject::class)->handle($this->admin, $this->project->id, $this->project->name, new Team($this->leader->id, null, [$this->ana->id]), $this->project->name, $this->leader->id, null, [])
        : fn () => app(DeactivatePerson::class)->handle($this->admin, $this->ana->id);

    oneAfterTheOther($leave, fn () => blocker($this->ana, $this->feature), AuthorizationException::class);
    expect(fn () => app(CreateFeature::class)->handle($this->ana, $this->project->id, new FeatureDetails('Avisos', null, '')))->toThrow(AuthorizationException::class)
        ->and(Blocker::query()->count())->toBe(0)
        ->and(DB::table('features')->count())->toBe(1);
})->with(['deja el proyecto', 'pierde la cuenta']);

test('RF-05: el permiso se mira con la fila de la persona ya tomada, y no se suelta hasta guardar', function (string $sql) {
    expect(rowHeldDuring($this->ana, $sql, fn () => blocker($this->ana, $this->feature)))->toBeTrue()
        ->and(Blocker::query()->count())->toBe(1);
})->with(['"model_has_roles"', 'insert into "blockers"', 'insert into "blocker_events"']);

test('RF-05: dos personas crean bloqueos en la misma feature y con la misma área sin esperarse', function () {
    $area = area($this->organization, 'Legal');
    $second = secondConnection();
    withoutWaiting(DB::connection());
    $second->beginTransaction();
    DB::setDefaultConnection('second');
    blocker($this->ana, $this->feature, ['suggestedAreaId' => $area->id]);
    DB::setDefaultConnection('pgsql');
    blocker($this->leader, $this->feature, ['suggestedAreaId' => $area->id]);
    // Ni quien cambia el nombre de la feature o del área mientras tanto.
    $area->update(['name' => 'Privacidad']);
    app(UpdateFeature::class)->handle($this->leader, $this->feature->id, $this->feature->details(), new FeatureDetails('Otro nombre', null, ''));
    $second->commit();

    expect(Blocker::query()->count())->toBe(2);
});

test('RF-03: dos features con el mismo nombre no se crean tampoco a la vez', function () {
    $create = fn (string $name): Closure => fn () => app(CreateFeature::class)->handle($this->ana, $this->project->id, new FeatureDetails($name, null, ''));

    oneAfterTheOther($create('Avisos'), $create('AVISOS'), NameTaken::class);
    expect(DB::table('features')->count())->toBe(2);
});

test('RF-03: dos personas corrigen a la vez la misma feature y la segunda no pisa a la primera', function () {
    $seen = $this->feature->details();
    $update = fn ($person, string $name): Closure => fn () => app(UpdateFeature::class)->handle($person, $this->feature->id, $seen, new FeatureDetails($name, null, ''));

    oneAfterTheOther($update($this->leader, 'La de quien lidera'), $update($this->ana, 'La de quien llega después'), ChangedMeanwhile::class);
    expect($this->feature->fresh()->name)->toBe('La de quien lidera');
});

// La de arriba nota que quien llega después lea la feature antes de esperar. Esta, que quien llega primero no la tome al leerla.
test('RF-03: al corregir una feature, lo que hay se lee con su fila ya tomada', function () {
    $second = secondConnection();
    withoutWaiting($second);
    $held = null;
    DB::listen(function ($query) use (&$held, $second): void {
        if ($held !== null || $query->connectionName !== 'pgsql' || ! str_contains($query->sql, '"model_has_roles"')) {
            return;
        }

        try {
            $second->table('features')->where('id', $this->feature->id)->update(['name' => 'La de otra persona']);
            $held = false;
        } catch (QueryException $exception) {
            $held = str_contains($exception->getMessage(), 'lock timeout');
        }
    });
    app(UpdateFeature::class)->handle($this->ana, $this->feature->id, $this->feature->details(), new FeatureDetails('Avisos', null, ''));

    expect($held)->toBeTrue()->and($this->feature->fresh()->name)->toBe('Avisos');
});

test('RF-05: si el área o la feature desaparecen a la vez que se envía, no se encuentran', function (string $table) {
    $area = area($this->organization, 'Legal');
    $id = $table === 'areas' ? $area->id : $this->feature->id;

    oneAfterTheOther(
        fn () => DB::table($table)->where('id', $id)->delete(),
        fn () => blocker($this->ana, $this->feature, ['suggestedAreaId' => $area->id]),
        ModelNotFoundException::class,
    );
    expect(Blocker::query()->count())->toBe(0);
})->with(['areas', 'features']);

test('RF-05: el área y la feature no desaparecen entre que se comprueban y se guarda el bloqueo', function (string $table) {
    $area = area($this->organization, 'Legal');
    $id = $table === 'areas' ? $area->id : $this->feature->id;
    $second = secondConnection();
    withoutWaiting($second);
    $held = null;
    DB::listen(function ($query) use (&$held, $second, $table, $id): void {
        if ($held !== null || $query->connectionName !== 'pgsql' || ! str_contains($query->sql, "from \"{$table}\"")) {
            return;
        }

        try {
            $second->table($table)->where('id', $id)->delete();
            $held = false;
        } catch (QueryException $exception) {
            $held = str_contains($exception->getMessage(), 'lock timeout');
        }
    });
    blocker($this->ana, $this->feature, ['suggestedAreaId' => $area->id]);

    expect($held)->toBeTrue();
})->with(['areas', 'features']);

test('CA-79: dos personas corrigen a la vez el mismo bloqueo y la segunda no pisa a la primera', function () {
    $blocker = blocker($this->ana, $this->feature);

    oneAfterTheOther(
        fn () => correct($this->leader, $blocker, ['decision' => 'La de quien lidera'], seen: 1),
        fn () => correct($this->ana, $blocker, ['decision' => 'La de quien llega después'], seen: 1),
        ChangedMeanwhile::class,
    );
    expect([$blocker->refresh()->decision, $blocker->version])->toBe(['La de quien lidera', 2])
        ->and(DB::table('blocker_events')->count())->toBe(2);
});

test('CA-79: si deja de estar por aprobar mientras se corrige, la corrección no se guarda', function () {
    $blocker = blocker($this->ana, $this->feature);

    oneAfterTheOther(
        fn () => putInStatus($blocker, BlockerStatus::Waiting),
        fn () => correct($this->ana, $blocker, ['decision' => 'La de quien llega después'], seen: 1),
        ActionRejected::class,
    );
    expect($blocker->refresh()->decision)->toBe('¿Qué tarjetas se admiten?')->and(DB::table('blocker_events')->count())->toBe(1);
});

// Las de arriba notan que quien llega después lea el bloqueo antes de esperar. Esta, que quien llega primero no lo tome al leerlo.
test('CA-79: al corregir, lo que hay se lee con la fila del bloqueo ya tomada', function (Closure $attempt) {
    $blocker = blocker($this->ana, $this->feature);
    $second = secondConnection();
    withoutWaiting($second);
    $held = null;
    DB::listen(function ($query) use (&$held, $second, $blocker, $attempt): void {
        if ($held !== null || $query->connectionName !== 'pgsql' || ! str_contains($query->sql, '"model_has_roles"')) {
            return;
        }

        try {
            $attempt($second->table('blockers')->where('id', $blocker->id));
            $held = false;
        } catch (QueryException $exception) {
            $held = str_contains($exception->getMessage(), 'lock timeout');
        }
    });
    correct($this->ana, $blocker, ['decision' => 'Otra']);

    expect($held)->toBeTrue()->and($blocker->refresh()->decision)->toBe('Otra');
})->with([
    'cambiarlo' => [fn (Builder $row) => $row->update(['status' => 'discarded'])],
    // Si dos personas pudieran tomarla a la vez para corregirlo, después se esperarían la una a la otra: un error 500 y no un 409.
    'tomarla para leerlo' => [fn (Builder $row) => $row->sharedLock()->first()],
]);

test('CA-146: quien deja el proyecto o pierde la cuenta a la vez que corrige no cambia nada', function (string $how) {
    $blocker = blocker($this->ana, $this->feature);
    $leave = $how === 'deja el proyecto'
        ? fn () => app(UpdateProject::class)->handle($this->admin, $this->project->id, $this->project->name, new Team($this->leader->id, null, [$this->ana->id]), $this->project->name, $this->leader->id, null, [])
        : fn () => app(DeactivatePerson::class)->handle($this->admin, $this->ana->id);

    oneAfterTheOther($leave, fn () => correct($this->ana, $blocker, ['decision' => 'Otra']), AuthorizationException::class);
    expect($blocker->refresh()->decision)->toBe('¿Qué tarjetas se admiten?')->and(DB::table('blocker_events')->count())->toBe(1);
})->with(['deja el proyecto', 'pierde la cuenta']);

test('CA-146: el permiso para corregir se mira con la fila de la persona ya tomada, y no se suelta hasta guardar', function (string $sql) {
    $blocker = blocker($this->ana, $this->feature);

    expect(rowHeldDuring($this->ana, $sql, fn () => correct($this->ana, $blocker, ['decision' => 'Otra'])))->toBeTrue();
})->with(['"model_has_roles"', 'update "blockers"', 'insert into "blocker_events"']);

test('RF-08: el área y la feature elegidas no desaparecen entre que se comprueban y se guarda la corrección', function (string $table) {
    $blocker = blocker($this->ana, $this->feature);
    $chosen = ['areas' => area($this->organization, 'Legal')->id, 'features' => feature($this->project, 'Otra')->id];
    $second = secondConnection();
    withoutWaiting($second);
    $held = null;
    DB::listen(function ($query) use (&$held, $second, $table, $chosen): void {
        if ($held !== null || $query->connectionName !== 'pgsql' || ! str_contains($query->sql, "from \"{$table}\"") || ! in_array($chosen[$table], $query->bindings, true)) {
            return;
        }

        try {
            $second->table($table)->where('id', $chosen[$table])->delete();
            $held = false;
        } catch (QueryException $exception) {
            $held = str_contains($exception->getMessage(), 'lock timeout');
        }
    });
    correct($this->ana, $blocker, ['featureId' => $chosen['features'], 'suggestedAreaId' => $chosen['areas']]);

    expect($held)->toBeTrue()->and($blocker->refresh()->feature_id)->toBe($chosen['features']);
})->with(['areas', 'features']);

test('CA-78: cambiar de feature o de área consta aunque sus nombres se intercambien a la vez', function (string $table) {
    $old = ['areas' => area($this->organization, 'Uno')->id, 'features' => feature($this->project, 'Uno')->id];
    $new = ['areas' => area($this->organization, 'Dos')->id, 'features' => feature($this->project, 'Dos')->id];
    $blocker = blocker($this->ana, $this->feature, ['featureId' => $old['features'], 'suggestedAreaId' => $old['areas']]);
    $second = secondConnection();
    withoutWaiting($second);
    $swapped = false;
    // En cuanto se lee la elegida: «Dos» pasa a «Tres», y la de antes, a «Dos».
    DB::listen(function ($query) use (&$swapped, $second, $table, $old, $new): void {
        if ($swapped || $query->connectionName !== 'pgsql' || ! str_contains($query->sql, "from \"{$table}\"") || ! in_array($new[$table], $query->bindings, true)) {
            return;
        }

        $swapped = true;
        foreach ([[$new[$table], 'Tres'], [$old[$table], 'Dos']] as [$id, $name]) {
            $second->table($table)->where('id', $id)->update(['name' => $name] + ($table === 'features' ? ['read_as' => mb_strtolower($name)] : []));
        }
    });
    correct($this->ana, $blocker, [$table === 'features' ? 'featureId' : 'suggestedAreaId' => $new[$table]] + ['featureId' => $old['features'], 'suggestedAreaId' => $old['areas']]);

    $change = json_decode((string) DB::table('blocker_events')->where('action', 'corrected')->sole()->what_changed, true)[0];
    expect($swapped)->toBeTrue()->and($change['before'])->toBe('Dos')->and($change['after'])->toBe('Tres');
})->with(['areas', 'features']);
