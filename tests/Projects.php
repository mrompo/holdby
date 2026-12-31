<?php

// Ayudas para las pruebas de los proyectos.

use App\Application\Projects\CreateProject;
use App\Domain\Projects\ProjectPermission;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectPermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** @param list<Person> $members */
function project(Person $admin, Person $leader, ?Person $deputy = null, array $members = [], string $name = 'App de reservas'): Project
{
    return app(CreateProject::class)->handle(
        $admin,
        $name,
        $leader->id,
        $deputy?->id,
        array_map(fn (Person $member): int => $member->id, $members),
    );
}

/** @return list<string> Los permisos que la app le reconoce en ese proyecto. */
function permissionsIn(Person $person, Project $project): array
{
    $allowed = array_filter(
        ProjectPermission::cases(),
        fn (ProjectPermission $permission): bool => app(ProjectPermissions::class)->allows($person, $project, $permission),
    );

    return array_values(array_map(fn (ProjectPermission $permission): string => $permission->value, $allowed));
}

/** @return array<int, string> El rol de cada persona del proyecto, tal como está guardado. */
function rolesOf(Project $project): array
{
    return DB::table('model_has_roles')
        ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
        ->where('model_has_roles.project_id', $project->id)
        ->orderBy('model_has_roles.model_id')
        ->pluck('roles.name', 'model_has_roles.model_id')
        ->all();
}

/** Todo lo que se puede cambiar al administrar una organización, con sus proyectos y sus equipos. */
function everythingWithProjects(): array
{
    return [
        ...everythingAdministered(),
        ...array_map(
            fn (array $table): array => DB::table($table[0])->orderByRaw($table[1])->get()->map(fn (object $row) => (array) $row)->all(),
            [['projects', 'id'], ['model_has_roles', 'project_id, model_id']],
        ),
    ];
}

function projectsMigration(): Migration
{
    return require database_path('migrations/2026_12_31_000000_create_projects_and_permissions.php');
}
