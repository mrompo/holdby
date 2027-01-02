<?php

use App\Infrastructure\Access\LinkEvent;
use App\Infrastructure\Access\Person;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

// PostgreSQL deshace también los cambios de estructura al terminar la prueba.
function areasMigration(): Migration
{
    return require database_path('migrations/2026_12_30_000000_add_areas_and_deactivation.php');
}

function administrationMigration(): Migration
{
    return require database_path('migrations/2026_12_29_000002_add_administration_and_activation.php');
}

test('RF-04: al migrar, quien ya tenía contraseña queda activado', function () {
    reasonsMigration()->down();
    approvalsMigration()->down();
    correctionsMigration()->down();
    blockersMigration()->down();
    projectsMigration()->down();
    areasMigration()->down();
    administrationMigration()->down();
    $created = '2026-01-15 10:00:00+00';
    $organization = DB::table('organizations')->insertGetId(['name' => 'Tienda Norte', 'created_at' => $created, 'updated_at' => $created]);
    foreach (['con@norte.example' => 'una-huella', 'sin@norte.example' => null] as $email => $password) {
        DB::table('people')->insert([
            'organization_id' => $organization, 'name' => 'Leo', 'email' => $email, 'password' => $password,
            'created_at' => $created, 'updated_at' => $created,
        ]);
    }

    administrationMigration()->up();

    $with = Person::findByEmail('con@norte.example');
    $without = Person::findByEmail('sin@norte.example');
    expect($with->activated_at?->equalTo($created))->toBeTrue()
        ->and($with->first_activated_at?->equalTo($created))->toBeTrue()
        ->and($without->activated_at)->toBeNull()
        ->and($without->first_activated_at)->toBeNull();
});

test('RF-37: la migración no se deshace si se perderían las cuentas de HoldBy', function () {
    holdByAdmin();
    reasonsMigration()->down();
    approvalsMigration()->down();
    correctionsMigration()->down();
    blockersMigration()->down();
    projectsMigration()->down();
    areasMigration()->down();

    expect(fn () => administrationMigration()->down())->toThrow(RuntimeException::class, 'No se puede deshacer')
        ->and(Person::query()->count())->toBe(1)
        ->and(Schema::hasTable('activation_links'))->toBeTrue();
});

test('RF-04: la migración no se deshace si se perdería el registro de enlaces', function () {
    // Sin ninguna cuenta de HoldBy: quien da el enlace es de la organización.
    [, $person] = organizationWithAdmin(activated: true);
    linkFor($person, $person);
    reasonsMigration()->down();
    approvalsMigration()->down();
    correctionsMigration()->down();
    blockersMigration()->down();
    projectsMigration()->down();
    areasMigration()->down();

    expect(fn () => administrationMigration()->down())->toThrow(RuntimeException::class, 'No se puede deshacer')
        ->and(LinkEvent::query()->count())->toBe(1);
});

test('RF-01: la migración de las áreas no se deshace si se perderían áreas o cuentas desactivadas', function (string $data) {
    [$organization] = orgAdmin();
    match ($data) {
        'un área' => area($organization, 'Legal'),
        'una cuenta desactivada' => member($organization)->forceFill([
            'activated_at' => null, 'password' => null, 'deactivated_at' => now(),
        ])->save(),
        'una cuenta reactivada' => member($organization, activated: false)->forceFill(['reactivated_at' => now()])->save(),
    };
    reasonsMigration()->down();
    approvalsMigration()->down();
    correctionsMigration()->down();
    blockersMigration()->down();
    projectsMigration()->down();

    expect(fn () => areasMigration()->down())->toThrow(RuntimeException::class, 'No se puede deshacer')
        ->and(Schema::hasTable('area_person'))->toBeTrue()
        ->and(Schema::hasColumn('people', 'deactivated_at'))->toBeTrue();
})->with(['un área', 'una cuenta desactivada', 'una cuenta reactivada']);

// La 0.3.0 está publicada: sus datos tienen que seguir como estaban.
test('RF-01: al actualizar desde la 0.3.0 las cuentas, sus enlaces y el registro siguen igual', function () {
    reasonsMigration()->down();
    approvalsMigration()->down();
    correctionsMigration()->down();
    blockersMigration()->down();
    projectsMigration()->down();
    areasMigration()->down();
    [, $admin] = orgAdmin();
    [, $pending] = organizationWithAdmin('Tienda Sur');
    $link = linkFor($pending);
    $tables = ['organizations', 'people', 'activation_links', 'link_events'];
    $rows = fn (): array => array_map(fn (string $table): array => DB::table($table)->orderBy('id')->get()->map(fn (object $row): array => (array) $row)->all(), $tables);
    $before = $rows();

    areasMigration()->up();
    projectsMigration()->up();
    blockersMigration()->up();
    correctionsMigration()->up();
    approvalsMigration()->up();
    reasonsMigration()->up();

    // Las columnas que ya existían, con lo que tenían.
    $after = $rows();
    foreach ($before as $index => $table) {
        expect(array_map(fn (array $row, array $old): array => array_intersect_key($row, $old), $after[$index], $table))->toEqual($table);
    }

    expect($after[1])->toHaveCount(count($before[1]))
        ->and($admin->fresh()->deactivated_at)->toBeNull()
        ->and($admin->fresh()->activated_at)->not->toBeNull()
        ->and($pending->fresh()->reactivated_at)->toBeNull();
    openLink($this, $link)->assertOk();
});

test('RF-02: la migración de los proyectos no se deshace si se perdería alguno', function () {
    [$organization, $admin] = orgAdmin();
    project($admin, member($organization));

    reasonsMigration()->down();
    approvalsMigration()->down();
    correctionsMigration()->down();
    blockersMigration()->down();

    expect(fn () => projectsMigration()->down())->toThrow(RuntimeException::class, 'No se puede deshacer')
        ->and(Schema::hasTable('model_has_roles'))->toBeTrue()
        ->and(DB::table('projects')->count())->toBe(1);
});

// La 0.6.0 está publicada: sus datos tienen que seguir como estaban y admitir proyectos.
test('RF-02: al actualizar desde la 0.6.0 las cuentas y las áreas siguen igual y admiten proyectos', function () {
    reasonsMigration()->down();
    approvalsMigration()->down();
    correctionsMigration()->down();
    blockersMigration()->down();
    projectsMigration()->down();
    [$organization, $admin] = orgAdmin();
    $person = member($organization);
    area($organization, 'Legal', $person);
    linkFor(member($organization, activated: false), $admin);
    $before = everythingAdministered();

    projectsMigration()->up();
    blockersMigration()->up();
    correctionsMigration()->up();
    approvalsMigration()->up();
    reasonsMigration()->up();

    expect(everythingAdministered())->toEqual($before)
        ->and(permissionsIn($person, project($admin, $person)))->toContain('add_members');
});

test('RF-03: la migración de los bloqueos no se deshace si se perdería alguna feature', function () {
    [, $admin] = orgAdmin();
    feature(project($admin, $admin));

    expect(fn () => blockersMigration()->down())->toThrow(RuntimeException::class, 'No se puede deshacer')
        ->and(DB::table('features')->count())->toBe(1)
        ->and(Schema::hasTable('blocker_events'))->toBeTrue();
});

// La anterior guarda proyectos: tienen que seguir como estaban y admitir bloqueos.
test('RF-05: al actualizar, los proyectos y sus equipos siguen igual y admiten bloqueos', function () {
    reasonsMigration()->down();
    approvalsMigration()->down();
    correctionsMigration()->down();
    blockersMigration()->down();
    [$organization, $admin] = orgAdmin();
    $ana = member($organization);
    $project = project($admin, $admin, members: [$ana]);
    $before = everythingWithProjects();

    blockersMigration()->up();
    correctionsMigration()->up();
    approvalsMigration()->up();
    reasonsMigration()->up();

    expect(everythingWithProjects())->toEqual($before)
        ->and(blocker($ana, feature($project))->status->label())->toBe('Por aprobar');
});

// Las pruebas vacían la base de datos: con otra, borrarían la de desarrollo.
test('C5: las pruebas usan PostgreSQL y la base holdby_test', function () {
    expect(DB::connection()->getDriverName())->toBe('pgsql')
        ->and(DB::scalar('select current_database()'))->toBe('holdby_test');
});
