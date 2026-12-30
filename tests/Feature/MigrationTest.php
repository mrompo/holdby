<?php

use App\Infrastructure\Access\LinkEvent;
use App\Infrastructure\Access\Person;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/../SignsIn.php';

// PostgreSQL deshace también los cambios de estructura al terminar la prueba.
function administrationMigration(): Migration
{
    return require database_path('migrations/2026_12_29_000002_add_administration_and_activation.php');
}

test('RF-04: al migrar, quien ya tenía contraseña queda activado', function () {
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

    expect(fn () => administrationMigration()->down())->toThrow(RuntimeException::class, 'No se puede deshacer')
        ->and(Person::query()->count())->toBe(1)
        ->and(Schema::hasTable('activation_links'))->toBeTrue();
});

test('RF-04: la migración no se deshace si se perdería el registro de enlaces', function () {
    // Sin ninguna cuenta de HoldBy: quien da el enlace es de la organización.
    [, $person] = organizationWithAdmin(activated: true);
    linkFor($person, $person);

    expect(fn () => administrationMigration()->down())->toThrow(RuntimeException::class, 'No se puede deshacer')
        ->and(LinkEvent::query()->count())->toBe(1);
});
