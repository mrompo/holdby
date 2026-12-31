<?php

use App\Application\Organizations\AccountDeactivated;
use App\Application\Organizations\NameTaken;
use App\Application\Projects\CreateProject;
use App\Application\Projects\LeaderRequired;
use App\Application\Projects\NameRequired;
use App\Application\Projects\NameTooLong;
use App\Application\Projects\UpdateProject;
use App\Domain\Projects\ProjectPermission;
use App\Domain\Projects\ProjectRole;
use App\Domain\Projects\RepeatedPerson;
use App\Domain\Projects\Team;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectPermissions;
use App\Infrastructure\Projects\ProjectTeam;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\PermissionRegistrar;
use Tests\CheckPermissionJob;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
});

// Escritos a mano, como los dice la especificación: si salieran del código, no probarían nada.
const EVERY_PERMISSION = [
    'view_dashboard', 'create_blockers', 'create_features', 'propose_delays', 'decide_delays', 'approve_blockers',
    'return_blockers', 'discard_blockers', 'cancel_blockers', 'review_answers', 'close_features', 'reopen_features',
    'add_members',
];

const MEMBER_PERMISSIONS = ['view_dashboard', 'create_blockers', 'create_features', 'propose_delays'];

function everyProjectRow(): array
{
    return [
        DB::table('projects')->orderBy('id')->get()->all(),
        DB::table('model_has_roles')->orderBy('project_id')->orderBy('model_id')->orderBy('role_id')->get()->all(),
    ];
}

test('CA-45: el líder y su suplente tienen todos los permisos del proyecto', function () {
    [$organization, $admin] = orgAdmin();
    [$leader, $deputy] = [member($organization), member($organization)];
    $project = project($admin, $leader, $deputy);

    expect(permissionsIn($leader, $project))->toBe(EVERY_PERMISSION)
        ->and(permissionsIn($deputy, $project))->toBe(EVERY_PERMISSION);
});

test('CA-45: un miembro solo puede ver, crear y proponer retrasos', function () {
    [$organization, $admin] = orgAdmin();
    [$leader, $member] = [member($organization), member($organization)];
    $project = project($admin, $leader, members: [$member]);

    expect(permissionsIn($member, $project))->toBe(MEMBER_PERMISSIONS);
});

test('CA-46: el rol de un proyecto no vale en otro', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $led = project($admin, $ana, name: 'App de reservas');
    $other = project($admin, $leo, members: [$ana], name: 'Web de ayuda');
    $permissions = app(ProjectPermissions::class);
    $approves = fn (Project $project): bool => $permissions->allows($ana, $project, ProjectPermission::ApproveBlockers);

    // Seguidos, con la misma persona en memoria: ninguno hereda lo del anterior.
    expect($approves($led))->toBeTrue()
        ->and($approves($other))->toBeFalse()
        ->and($approves($led))->toBeTrue();
});

test('RF-02: un proyecto no admite dos líderes ni dos suplentes', function (ProjectRole $role, string $index) {
    [$organization, $admin] = orgAdmin();
    [$leader, $deputy, $third] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $leader, $deputy);
    $before = everyProjectRow();

    expect(fn () => DB::transaction(fn () => app(ProjectTeam::class)->give($project, $third, $role)))
        ->toThrow(UniqueConstraintViolationException::class, $index)
        ->and(everyProjectRow())->toEqual($before);
})->with([
    'otro líder' => [ProjectRole::Leader, 'model_has_roles_one_leader'],
    'otro suplente' => [ProjectRole::Deputy, 'model_has_roles_one_deputy'],
]);

test('RF-02: un proyecto no se crea sin líder', function () {
    [$organization, $admin] = orgAdmin();
    $member = member($organization);

    expect(fn () => app(CreateProject::class)->handle($admin, 'App de reservas', null, $member->id, []))
        ->toThrow(LeaderRequired::class)
        ->and(everyProjectRow())->toBe([[], []]);
});

test('RF-02: una persona no tiene dos roles en el mismo proyecto', function (ProjectRole $role) {
    [$organization, $admin] = orgAdmin();
    $leader = member($organization);
    $project = project($admin, $leader);

    expect(fn () => DB::transaction(fn () => app(ProjectTeam::class)->give($project, $leader, $role)))
        ->toThrow(UniqueConstraintViolationException::class, 'model_has_roles_one_role_per_person')
        ->and(rolesOf($project))->toBe([$leader->id => 'leader']);
})->with(['como suplente' => [ProjectRole::Deputy], 'como miembro' => [ProjectRole::Member]]);

test('RF-02: una persona no tiene dos roles en el mismo proyecto, tampoco al crearlo', function (string $case) {
    [$organization, $admin] = orgAdmin();
    [$one, $two] = [member($organization), member($organization)];
    [$deputy, $members] = match ($case) {
        'líder y suplente' => [$one->id, []],
        'líder y miembro' => [null, [$one->id]],
        'suplente y miembro' => [$two->id, [$two->id]],
    };

    expect(fn () => app(CreateProject::class)->handle($admin, 'App de reservas', $one->id, $deputy, $members))
        ->toThrow(RepeatedPerson::class)
        ->and(everyProjectRow())->toBe([[], []]);
})->with(['líder y suplente', 'líder y miembro', 'suplente y miembro']);

test('RF-02: administrar la organización no da permisos en sus proyectos', function () {
    [$organization, $admin] = orgAdmin();
    $project = project($admin, member($organization));

    expect(permissionsIn($admin, $project))->toBe([])
        ->and(permissionsIn(holdByAdmin(), $project))->toBe([]);
});

// Al desactivarla sale de sus proyectos. Esto es por si algo le dejara o le devolviera un rol.
test('CA-144: una cuenta desactivada no tiene permisos, aunque conserve un rol', function (ProjectRole $role) {
    [$organization, $admin] = orgAdmin();
    $leo = member($organization);
    $project = project($admin, $admin);
    if ($role === ProjectRole::Leader) {
        DB::table('model_has_roles')->where('project_id', $project->id)->delete();
    }
    app(ProjectTeam::class)->give($project, $leo, $role);
    expect(permissionsIn($leo, $project))->not->toBe([]);

    $leo->forceFill(['activated_at' => null, 'password' => null, 'deactivated_at' => now()])->save();

    expect(permissionsIn($leo->fresh(), $project))->toBe([])
        ->and(rolesOf($project)[$leo->id])->toBe($role->value);
})->with(ProjectRole::cases());

test('RF-02: si no se indica el proyecto a la librería, se rechaza', function () {
    [$organization, $admin] = orgAdmin();
    $leader = member($organization);
    $project = project($admin, $leader);

    expect(app(ProjectPermissions::class)->allows($leader, $project, ProjectPermission::AddMembers))->toBeTrue()
        // Sin pasar por el único punto, ni la librería ni las puertas de Laravel heredan el proyecto anterior.
        ->and(getPermissionsTeamId())->toBeNull()
        ->and($leader->checkPermissionTo('add_members'))->toBeFalse()
        ->and($leader->hasRole('leader'))->toBeFalse()
        ->and($leader->can('add_members'))->toBeFalse();
});

test('RF-02: un proyecto que quedara indicado de antes no se usa', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $led = project($admin, $ana, name: 'App de reservas');
    $other = project($admin, $leo, name: 'Web de ayuda');

    setPermissionsTeamId($led->id);
    // La relación ya cargada con el otro proyecto tampoco cuenta.
    expect($ana->hasRole('leader'))->toBeTrue()
        ->and($ana->can('add_members'))->toBeFalse()
        ->and(permissionsIn($ana, $other))->toBe([]);
});

test('RF-02: si la comprobación falla, el proyecto no queda indicado', function () {
    [$organization, $admin] = orgAdmin();
    $leader = member($organization);
    $project = project($admin, $leader);
    // Un permiso que la base de datos ya no tiene hace que la librería lance una excepción.
    DB::table('permissions')->where('name', 'add_members')->delete();
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    expect(fn () => app(ProjectPermissions::class)->allows($leader, $project, ProjectPermission::AddMembers))
        ->toThrow(PermissionDoesNotExist::class)
        ->and(getPermissionsTeamId())->toBeNull()
        ->and($leader->relationLoaded('roles'))->toBeFalse();
});

test('CA-46: el rol de un proyecto no vale en otro, tampoco en la cola', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $led = project($admin, $ana, name: 'App de reservas');
    $other = project($admin, $leo, members: [$ana], name: 'Web de ayuda');
    CheckPermissionJob::$answers = [];
    config(['queue.default' => 'database']);

    CheckPermissionJob::dispatch($ana->id, $led->id);
    CheckPermissionJob::dispatch($ana->id, $other->id);
    CheckPermissionJob::dispatch($ana->id, $led->id);
    // Esperan en la cola: si se ejecutaran al enviarlos, esto no probaría el proceso que los atiende.
    expect(DB::table('jobs')->count())->toBe(3)
        ->and(CheckPermissionJob::$answers)->toBe([]);
    // Sin margen de memoria, con la suite entera el proceso pararía tras el primer trabajo.
    Artisan::call('queue:work', ['--stop-when-empty' => true, '--memory' => 1024]);

    expect(CheckPermissionJob::$answers)->toBe([true, false, true]);
});

test('RF-02: un cambio de rol se nota en la siguiente comprobación', function () {
    [$organization, $admin] = orgAdmin();
    [$leader, $member] = [member($organization), member($organization)];
    $project = project($admin, $leader, members: [$member]);
    expect(permissionsIn($member, $project))->toBe(MEMBER_PERMISSIONS);

    DB::table('model_has_roles')->where('model_id', $member->id)->delete();
    expect(permissionsIn($member, $project))->toBe([]);

    app(ProjectTeam::class)->give($project, $member, ProjectRole::Deputy);
    expect(permissionsIn($member, $project))->toBe(EVERY_PERMISSION);
});

test('RF-02: la lista de permisos de la base de datos es la del código', function () {
    $stored = DB::table('permissions')->orderBy('id')->pluck('name')->all();

    expect(array_column(ProjectPermission::cases(), 'value'))->toBe(EVERY_PERMISSION)
        ->and($stored)->toBe(EVERY_PERMISSION)
        ->and(DB::table('roles')->orderBy('id')->pluck('name')->all())->toBe(array_column(ProjectRole::cases(), 'value'));
});

test('RF-02: la base de datos no admite un permiso que no esté en la lista', function () {
    expect(fn () => DB::transaction(fn () => DB::table('permissions')->insert(['name' => 'delete_project', 'guard_name' => 'web'])))
        ->toThrow(QueryException::class, 'permissions_name_check');
});

// La librería deja dar un permiso suelto a una persona: sería un permiso que no viene de su rol.
test('RF-02: nadie recibe un permiso que no venga de su rol', function () {
    [$organization, $admin] = orgAdmin();
    $member = member($organization);
    $project = project($admin, member($organization), members: [$member]);
    setPermissionsTeamId($project->id);

    expect(fn () => DB::transaction(fn () => $member->givePermissionTo('add_members')))
        ->toThrow(QueryException::class, 'model_has_permissions_none');
});

test('RF-01: un proyecto se guarda con su líder, su suplente y sus miembros', function () {
    [$organization, $admin] = orgAdmin();
    [$leader, $deputy, $one, $two] = [member($organization), member($organization), member($organization), member($organization)];

    $project = project($admin, $leader, $deputy, [$one, $two, $one]);

    expect($project->organization_id)->toBe($organization->id)
        ->and(rolesOf($project))->toBe([$leader->id => 'leader', $deputy->id => 'deputy', $one->id => 'member', $two->id => 'member']);
});

test('CA-72: se puede elegir a quien aún no ha activado su cuenta', function () {
    [$organization, $admin] = orgAdmin();
    $pending = member($organization, activated: false);

    expect(rolesOf(project($admin, $pending)))->toBe([$pending->id => 'leader']);
});

test('CA-144: a una cuenta desactivada no se la elige para un proyecto', function (string $role) {
    [$organization, $admin] = orgAdmin();
    [$leader, $gone] = [member($organization), member($organization)];
    $gone->forceFill(['activated_at' => null, 'password' => null, 'deactivated_at' => now()])->save();

    expect(fn () => app(CreateProject::class)->handle(
        $admin,
        'App de reservas',
        $role === 'líder' ? $gone->id : $leader->id,
        $role === 'suplente' ? $gone->id : null,
        $role === 'miembro' ? [$gone->id] : [],
    ))->toThrow(AccountDeactivated::class)
        ->and(everyProjectRow())->toBe([[], []]);
})->with(['líder', 'suplente', 'miembro']);

test('RF-01: un proyecto no admite personas de otra organización', function (string $role) {
    [$organization, $admin] = orgAdmin();
    [$other] = orgAdmin('Tienda Sur');
    [$leader, $outsider] = [member($organization), member($other)];

    expect(fn () => app(CreateProject::class)->handle(
        $admin,
        'App de reservas',
        $role === 'líder' ? $outsider->id : $leader->id,
        $role === 'suplente' ? $outsider->id : null,
        $role === 'miembro' ? [$outsider->id] : [],
    ))->toThrow(ModelNotFoundException::class)
        ->and(everyProjectRow())->toBe([[], []]);
})->with(['líder', 'suplente', 'miembro']);

// Aunque el código se equivoque: lo impiden las claves de la base de datos.
test('RF-01: un proyecto no admite personas de otra organización, tampoco en la base de datos', function (string $organizationOfRow) {
    [$organization, $admin] = orgAdmin();
    [$other] = orgAdmin('Tienda Sur');
    $outsider = member($other);
    $project = project($admin, member($organization));
    $row = [
        'project_id' => $project->id, 'role_id' => DB::table('roles')->where('name', 'member')->value('id'),
        'model_type' => 'person', 'model_id' => $outsider->id,
        'organization_id' => $organizationOfRow === 'la del proyecto' ? $organization->id : $other->id,
    ];

    expect(fn () => DB::transaction(fn () => DB::table('model_has_roles')->insert($row)))
        ->toThrow(QueryException::class, $organizationOfRow === 'la del proyecto' ? 'model_has_roles_person_foreign' : 'model_has_roles_project_foreign');
})->with(['la del proyecto', 'la de la persona']);

test('RF-01: solo el administrador crea y cambia proyectos', function (string $who) {
    [$organization, $admin] = orgAdmin();
    $leader = member($organization);
    project($admin, $leader);
    $actor = $who === 'el líder' ? $leader : holdByAdmin();
    $before = everyProjectRow();

    expect(fn () => app(CreateProject::class)->handle($actor, 'Web de ayuda', $leader->id, null, []))
        ->toThrow(AuthorizationException::class)
        ->and(everyProjectRow())->toEqual($before);
})->with(['el líder', 'quien administra HoldBy']);

test('RF-01: dos proyectos de la misma organización no se llaman igual', function () {
    [$organization, $admin] = orgAdmin();
    [$other, $otherAdmin] = orgAdmin('Tienda Sur');
    $leader = member($organization);
    project($admin, $leader);
    $before = everyProjectRow();

    expect(fn () => project($admin, $leader, name: 'app de reservas'))->toThrow(NameTaken::class)
        ->and(everyProjectRow())->toEqual($before)
        // Otra organización sí puede tener el suyo.
        ->and(project($otherAdmin, member($other))->name)->toBe('App de reservas');
});

// Los roles iniciales no tienen proyecto: el índice tiene que comparar también los nulos.
test('RF-02: la base de datos no admite dos roles iniciales con el mismo nombre', function (string $role) {
    $row = ['project_id' => null, 'name' => $role, 'guard_name' => 'web'];

    expect(fn () => DB::transaction(fn () => DB::table('roles')->insert($row)))
        ->toThrow(UniqueConstraintViolationException::class, 'roles_project_id_name_guard_name_unique');
})->with(['leader', 'deputy', 'member']);

// Con SQL directo: la librería quita las asignaciones antes de borrar con Eloquent (ADR 0010).
test('RF-02: la base de datos no deja borrar lo que sostiene una asignación', function (string $what, string $constraint) {
    [$organization, $admin] = orgAdmin();
    $member = member($organization);
    $project = project($admin, member($organization), members: [$member]);
    [$table, $id] = match ($what) {
        'el rol' => ['roles', DB::table('roles')->where('name', 'member')->value('id')],
        'el proyecto' => ['projects', $project->id],
        'la persona' => ['people', $member->id],
    };
    $before = everyProjectRow();

    expect(fn () => DB::transaction(fn () => DB::table($table)->where('id', $id)->delete()))
        ->toThrow(QueryException::class, $constraint)
        ->and(everyProjectRow())->toEqual($before);
})->with([
    'el rol' => ['el rol', 'model_has_roles_role_id_foreign'],
    'el proyecto' => ['el proyecto', 'model_has_roles_project_foreign'],
    'la persona' => ['la persona', 'model_has_roles_person_foreign'],
]);

test('RF-02: la base de datos no deja borrar una organización con proyectos', function () {
    // Sin personas: si las tuviera, las frenaría su propia clave y no la de los proyectos.
    $organization = Organization::factory()->create();
    Project::query()->create(['organization_id' => $organization->id, 'name' => 'App de reservas']);

    expect(fn () => DB::transaction(fn () => DB::table('organizations')->where('id', $organization->id)->delete()))
        ->toThrow(QueryException::class, 'projects_organization_id_foreign')
        ->and(DB::table('projects')->count())->toBe(1);
});

test('RF-02: la base de datos solo da roles a personas', function () {
    [$organization, $admin] = orgAdmin();
    $project = project($admin, member($organization));
    $row = [
        'project_id' => $project->id, 'role_id' => DB::table('roles')->where('name', 'member')->value('id'),
        'model_type' => 'organization', 'model_id' => member($organization)->id, 'organization_id' => $organization->id,
    ];

    expect(fn () => DB::transaction(fn () => DB::table('model_has_roles')->insert($row)))
        ->toThrow(QueryException::class, 'model_has_roles_model_type_check');
});

test('RF-01: el nombre de un proyecto nunca queda vacío, venga de donde venga', function (string $name) {
    [, $admin] = orgAdmin();
    $project = project($admin, $admin);
    $team = new Team($admin->id, null, []);

    expect(fn () => project($admin, $admin, name: $name))->toThrow(NameRequired::class)
        ->and(fn () => app(UpdateProject::class)->handle($admin, $project->id, $project->name, $team, $name, $admin->id, null, []))->toThrow(NameRequired::class)
        ->and(Project::query()->pluck('name')->all())->toBe(['App de reservas']);
})->with(['vacío' => '', 'con espacios' => '   ', 'con otros espacios' => " \t\n\u{00A0} "]);

test('RF-01: el nombre de un proyecto tiene 255 caracteres como máximo', function () {
    [$organization, $admin] = orgAdmin();
    $leader = member($organization);
    // Con tilde: se cuentan caracteres, no bytes.
    project($admin, $leader, name: str_repeat('é', 255));

    expect(fn () => project($admin, $leader, name: str_repeat('a', 256)))->toThrow(NameTooLong::class, '255 caracteres como máximo')
        ->and(Project::count())->toBe(1);
});
