<?php

// Ayudas para las pruebas de los proyectos.

use App\Application\Projects\CreateProject;
use App\Application\Projects\UpdateProject;
use App\Domain\Projects\ProjectPermission;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectPermissions;
use App\Infrastructure\Projects\ProjectTeam;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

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

/** Pone a otra persona a liderarlo, como lo haría quien administra. Quien lo lideraba queda como miembro. */
function changeLeader(Person $admin, Project $project, Person $to): void
{
    $now = app(ProjectTeam::class)->of($project);
    app(UpdateProject::class)->handle($admin, $project->id, $project->name, $now, $project->name, $to->id, $now->deputyId, array_values(array_diff($now->memberIds, [$to->id])));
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

/** @return array<string, string> Los proyectos que esa persona ve en «Mis proyectos», en orden, con el rol que se lee en cada uno. */
function ownProjects(TestCase $test, Person $person): array
{
    $page = asPerson($test, $person)->get('/proyectos')->assertOk();
    $rows = HTMLDocument::createFromString((string) $page->getContent(), LIBXML_NOERROR)->querySelectorAll('li[data-project]');

    return array_column(array_map(fn (Element $row): array => [
        trim((string) $row->querySelector('h2 a')?->textContent), trim((string) $row->querySelector('.hb-badge')?->textContent),
    ], iterator_to_array($rows, false)), 1, 0);
}

/** Llena el proyecto de miembros, sin pasar por la app. */
function fillWithMembers(Organization $organization, Project $project, int $count): void
{
    $now = now();
    $person = fn (int $i): array => [
        'organization_id' => $organization->id, 'name' => "Persona {$i}", 'email' => "p{$i}@tienda.example", 'password' => 'x',
        'activated_at' => $now, 'first_activated_at' => $now, 'created_at' => $now, 'updated_at' => $now,
    ];
    DB::table('people')->insert(array_map($person, range(1, $count)));
    DB::statement(<<<'SQL'
        INSERT INTO model_has_roles (project_id, role_id, model_type, model_id, organization_id)
        SELECT ?, (SELECT id FROM roles WHERE name = 'member'), 'person', id, organization_id FROM people WHERE organization_id = ? AND name LIKE 'Persona %'
        SQL, [$project->id, $organization->id]);
}
