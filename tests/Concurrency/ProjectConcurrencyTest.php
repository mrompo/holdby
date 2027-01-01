<?php

use App\Application\Organizations\AccountDeactivated;
use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Organizations\DeactivatePerson;
use App\Application\Organizations\LeadsProjects;
use App\Application\Projects\AddMember;
use App\Application\Projects\CannotBeAdded;
use App\Application\Projects\UpdateProject;
use App\Domain\Projects\ProjectRole;
use App\Domain\Projects\RepeatedPerson;
use App\Domain\Projects\Team;
use App\Domain\Projects\TooManyMembers;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
});

// Aquí no hay una transacción por prueba: la segunda conexión solo ve lo confirmado.

/** Otra conexión a la misma base de datos, como la de otra petición. */
function secondConnection(): Connection
{
    config(['database.connections.second' => config('database.connections.pgsql')]);

    return DB::connection('second');
}

/** Lo que espera a otra conexión más de medio segundo se rinde, en lugar de quedarse colgado. */
function withoutWaiting(Connection ...$connections): void
{
    foreach ($connections as $connection) {
        $connection->statement("SET lock_timeout = '500ms'");
    }
}

afterEach(function () {
    DB::connection('second')->rollBack();
    DB::purge('second');
});

test('RF-02: un proyecto no admite dos líderes ni dos suplentes, tampoco a la vez', function (ProjectRole $role, string $index) {
    [$organization, $admin] = orgAdmin();
    [$leader, $one, $two] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $leader);
    if ($role === ProjectRole::Leader) {
        DB::table('model_has_roles')->where('project_id', $project->id)->delete();
    }
    $second = secondConnection();
    withoutWaiting(DB::connection(), $second);
    $insert = fn (Connection $connection, int $personId) => $connection->table('model_has_roles')->insert([
        'project_id' => $project->id, 'role_id' => $connection->table('roles')->where('name', $role->value)->value('id'),
        'model_type' => 'person', 'model_id' => $personId, 'organization_id' => $organization->id,
    ]);

    $second->beginTransaction();
    $insert($second, $one->id);
    // Espera a que la otra decida: aún no sabe si habrá un líder o ninguno.
    expect(fn () => $insert(DB::connection(), $two->id))->toThrow(QueryException::class, 'lock timeout');

    $second->commit();
    expect(fn () => $insert(DB::connection(), $two->id))->toThrow(UniqueConstraintViolationException::class, $index)
        ->and(array_keys(rolesOf($project), $role->value))->toBe([$one->id]);
})->with([
    'líder' => [ProjectRole::Leader, 'model_has_roles_one_leader'],
    'suplente' => [ProjectRole::Deputy, 'model_has_roles_one_deputy'],
]);

test('RF-02: una persona no tiene dos roles en el mismo proyecto, tampoco a la vez', function () {
    [$organization, $admin] = orgAdmin();
    [$leader, $person] = [member($organization), member($organization)];
    $project = project($admin, $leader);
    $second = secondConnection();
    withoutWaiting(DB::connection(), $second);
    $insert = fn (Connection $connection, ProjectRole $role) => $connection->table('model_has_roles')->insert([
        'project_id' => $project->id, 'role_id' => $connection->table('roles')->where('name', $role->value)->value('id'),
        'model_type' => 'person', 'model_id' => $person->id, 'organization_id' => $organization->id,
    ]);

    $second->beginTransaction();
    $insert($second, ProjectRole::Deputy);
    expect(fn () => $insert(DB::connection(), ProjectRole::Member))->toThrow(QueryException::class, 'lock timeout');

    $second->commit();
    expect(fn () => $insert(DB::connection(), ProjectRole::Member))
        ->toThrow(UniqueConstraintViolationException::class, 'model_has_roles_one_role_per_person')
        ->and(rolesOf($project)[$person->id])->toBe('deputy');
});

test('RF-01: elegir a quien lidera a la vez que se desactiva su cuenta', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization);
    $second = secondConnection();
    withoutWaiting(DB::connection());

    // Una desactivación a medias: ya tiene la fila de la persona y aún no ha confirmado.
    $second->beginTransaction();
    $second->table('people')->where('id', $person->id)->update(['activated_at' => null, 'password' => null, 'deactivated_at' => now()]);
    expect(fn () => project($admin, $person))->toThrow(QueryException::class, 'lock timeout');

    $second->commit();
    expect(fn () => project($admin, $person))->toThrow(AccountDeactivated::class)
        ->and(DB::table('projects')->count())->toBe(0);
});

/**
 * Si otra conexión tiene que esperar por la fila de esa persona justo cuando se ejecuta esa consulta.
 *
 * @return bool|null Nada si la consulta no se ha ejecutado.
 */
function rowHeldDuring(Person $person, string $sql, Closure $action): ?bool
{
    $second = secondConnection();
    withoutWaiting($second);
    $held = null;
    DB::listen(function ($query) use (&$held, $second, $person, $sql): void {
        if ($held !== null || $query->connectionName !== 'pgsql' || ! str_contains($query->sql, $sql)) {
            return;
        }

        try {
            // Como al desactivarla. Se cambia el nombre: PostgreSQL mira las restricciones antes de esperar la
            // fila, y la clave ajena no lo impide.
            $second->table('people')->where('id', $person->id)->update(['name' => 'Otro nombre']);
            $held = false;
        } catch (QueryException $exception) {
            $held = str_contains($exception->getMessage(), 'lock timeout');
        }
    });
    $action();

    return $held;
}

test('RF-02: la persona elegida queda con su fila tomada hasta que se guarda el proyecto', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization);

    expect(rowHeldDuring($person, 'insert into "model_has_roles"', fn () => project($admin, $person)))->toBeTrue();
});

/**
 * Dos acciones a la vez: la primera, en la otra conexión, se queda sin confirmar; la segunda tiene que
 * esperarla, y cuando la primera confirma, se repite.
 *
 * @param  class-string<Throwable>|null  $refusal  Con qué se rechaza la que llega después, si se rechaza.
 */
function oneAfterTheOther(Closure $first, Closure $second, ?string $refusal = null): void
{
    $other = secondConnection();
    withoutWaiting(DB::connection());
    $other->beginTransaction();
    DB::setDefaultConnection('second');

    try {
        $first();
    } finally {
        DB::setDefaultConnection('pgsql');
    }

    expect($second)->toThrow(QueryException::class, 'lock timeout');
    $other->commit();
    $refusal === null ? $second() : expect($second)->toThrow($refusal);
}

/** Guarda el formulario de un proyecto, abierto cuando su equipo era ese. */
function updating(Person $admin, Project $project, Team $seen, Team $wanted): Closure
{
    return fn () => app(UpdateProject::class)
        ->handle($admin, $project->id, $project->name, $seen, $project->name, $wanted->leaderId, $wanted->deputyId, $wanted->memberIds);
}

function deactivating(Person $admin, Person $person): Closure
{
    return fn () => app(DeactivatePerson::class)->handle($admin, $person->id);
}

test('RF-01: elegir a quien lidera a la vez que se desactiva su cuenta, en un proyecto que ya existe', function (string $first) {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $ana);
    $choose = updating($admin, $project, new Team($ana->id, null, []), new Team($leo->id, null, []));
    $deactivate = deactivating($admin, $leo);

    if ($first === 'la desactivación') {
        oneAfterTheOther($deactivate, $choose, AccountDeactivated::class);
        expect(rolesOf($project))->toBe([$ana->id => 'leader'])
            ->and($leo->fresh()->deactivated_at)->not->toBeNull();
    } else {
        oneAfterTheOther($choose, $deactivate, LeadsProjects::class);
        expect(rolesOf($project))->toBe([$ana->id => 'member', $leo->id => 'leader'])
            ->and($leo->fresh()->deactivated_at)->toBeNull();
    }
})->with(['la desactivación', 'la elección']);

test('RF-01: guardar el equipo a la vez que se desactiva a uno de sus miembros no lo devuelve', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, members: [$leo]);

    oneAfterTheOther(
        deactivating($admin, $leo),
        updating($admin, $project, new Team($ana->id, null, [$leo->id]), new Team($ana->id, $mar->id, [$leo->id])),
        ChangedMeanwhile::class,
    );

    expect(rolesOf($project))->toBe([$ana->id => 'leader']);
});

test('RF-01: dos administradores guardan a la vez el mismo proyecto y el segundo no pisa al primero', function () {
    [$organization, $admin] = orgAdmin();
    $boss = member($organization, admin: true);
    [$ana, $leo, $mar] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, members: [$leo]);
    $seen = new Team($ana->id, null, [$leo->id]);

    oneAfterTheOther(
        updating($admin, $project, $seen, new Team($leo->id, null, [])),
        updating($boss, $project, $seen, new Team($mar->id, null, [$leo->id])),
        ChangedMeanwhile::class,
    );

    expect(rolesOf($project))->toBe([$ana->id => 'member', $leo->id => 'leader']);
});

test('RF-01: desactivar a la vez a dos personas del mismo proyecto no se bloquea ni deja a ninguna', function () {
    [$organization, $admin] = orgAdmin();
    $boss = member($organization, admin: true);
    [$ana, $leo, $mar] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, $leo, [$mar]);
    $other = secondConnection();
    withoutWaiting(DB::connection());
    $other->beginTransaction();
    DB::setDefaultConnection('second');
    deactivating($admin, $leo)();
    DB::setDefaultConnection('pgsql');

    expect(deactivating($boss, $mar))->toThrow(QueryException::class, 'lock timeout');
    $other->commit();
    deactivating($boss, $mar)();

    expect(rolesOf($project))->toBe([$ana->id => 'leader']);
});

// Las de arriba repiten la segunda acción entera, así que no ven si leyó algo antes de esperar. Estas, sí.
test('RF-01: al cambiar un proyecto, la persona elegida queda con su fila tomada hasta que se guarda', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $ana);
    $save = updating($admin, $project, new Team($ana->id, null, []), new Team($leo->id, null, []));

    expect(rowHeldDuring($leo, 'insert into "model_has_roles"', $save))->toBeTrue()
        ->and(rolesOf($project))->toBe([$ana->id => 'member', $leo->id => 'leader']);
});

test('RF-01: al cambiar un proyecto, su nombre y su equipo se leen con las filas ya tomadas', function (string $table) {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $ana);
    $save = updating($admin, $project, new Team($ana->id, null, []), new Team($leo->id, null, []));

    expect(rowHeldDuring($leo, "from \"{$table}\"", $save))->toBeTrue()
        ->and(rolesOf($project))->toBe([$ana->id => 'member', $leo->id => 'leader']);
})->with(['projects', 'model_has_roles']);

test('CA-144: al desactivar se mira qué lidera con su fila ya tomada', function () {
    [$organization, $admin] = orgAdmin();
    $leo = member($organization);

    expect(rowHeldDuring($leo, 'from "projects"', deactivating($admin, $leo)))->toBeTrue()
        ->and($leo->fresh()->deactivated_at)->not->toBeNull();
});

function adding(Person $actor, Project $project, Person $person): Closure
{
    return fn () => app(AddMember::class)->handle($actor, $project->id, $person->id);
}

test('RF-01: añadir a un miembro a la vez que se desactiva su cuenta', function (string $first) {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $ana);
    [$add, $deactivate] = [adding($ana, $project, $leo), deactivating($admin, $leo)];

    if ($first === 'la desactivación') {
        oneAfterTheOther($deactivate, $add, CannotBeAdded::class);
    } else {
        // Desactivar no se rechaza: espera, y después la saca.
        oneAfterTheOther($add, $deactivate);
    }

    expect(rolesOf($project))->toBe([$ana->id => 'leader'])
        ->and($leo->fresh()->deactivated_at)->not->toBeNull();
})->with(['la desactivación', 'añadirla']);

test('RF-01: dos personas añaden a la vez y el proyecto no pasa de 980 miembros', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar, $paz] = [member($organization), member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, $leo);
    fillWithMembers($organization, $project, 979);

    oneAfterTheOther(adding($ana, $project, $mar), adding($leo, $project, $paz), TooManyMembers::class);

    $roles = rolesOf($project);
    expect(count(array_keys($roles, 'member')))->toBe(980)
        ->and($roles)->toHaveKey($mar->id)->not->toHaveKey($paz->id);
});

test('RF-01: dos personas añaden a la misma a la vez y entra una sola vez', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, $leo);

    oneAfterTheOther(adding($ana, $project, $mar), adding($leo, $project, $mar), RepeatedPerson::class);

    expect(rolesOf($project))->toBe([$ana->id => 'leader', $leo->id => 'deputy', $mar->id => 'member']);
});

test('RF-01: quien deja de liderar a la vez ya no añade a nadie', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $ana);

    oneAfterTheOther(
        updating($admin, $project, new Team($ana->id, null, []), new Team($leo->id, null, [])),
        adding($ana, $project, $mar),
        AuthorizationException::class,
    );

    expect(rolesOf($project))->toBe([$ana->id => 'member', $leo->id => 'leader']);
});

test('RF-01: guardar el proyecto a la vez que el líder añade a alguien no lo quita', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $ana);

    oneAfterTheOther(
        adding($ana, $project, $mar),
        updating($admin, $project, new Team($ana->id, null, []), new Team($ana->id, $leo->id, [])),
        ChangedMeanwhile::class,
    );

    expect(rolesOf($project))->toBe([$ana->id => 'leader', $mar->id => 'member']);
});

test('RF-01: al añadir, todo se lee y se escribe con las filas ya tomadas', function (string $sql) {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $ana);

    // Se mira la fila de quien añade y la de quien entra: las dos deciden si se puede.
    foreach ([$ana, $leo] as $person) {
        DB::table('model_has_roles')->where('model_id', $leo->id)->delete();
        expect(rowHeldDuring($person, $sql, adding($ana, $project, $leo)))->toBeTrue();
    }
})->with([
    'el proyecto' => 'from "projects"', 'los permisos y el equipo' => '"model_has_roles"', 'el rol nuevo' => 'insert into "model_has_roles"',
]);
