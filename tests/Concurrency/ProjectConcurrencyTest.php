<?php

use App\Application\Organizations\AccountDeactivated;
use App\Domain\Projects\ProjectRole;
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

test('RF-02: la persona elegida queda con su fila tomada hasta que se guarda el proyecto', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization);
    $second = secondConnection();
    withoutWaiting($second);
    $blocked = null;
    DB::listen(function ($query) use (&$blocked, $second, $person): void {
        // Justo al escribir su rol, otra conexión intenta cambiar su fila, como al desactivarla. Se cambia el
        // nombre: PostgreSQL mira las restricciones antes de esperar la fila, y la clave ajena no lo impide.
        if ($blocked === null && str_starts_with($query->sql, 'insert into "model_has_roles"')) {
            try {
                $second->table('people')->where('id', $person->id)->update(['name' => 'Otro nombre']);
                $blocked = false;
            } catch (QueryException $exception) {
                $blocked = str_contains($exception->getMessage(), 'lock timeout');
            }
        }
    });

    project($admin, $person);

    expect($blocked)->toBeTrue();
});
