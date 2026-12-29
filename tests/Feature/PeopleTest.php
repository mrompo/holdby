<?php

use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

test('RNF-05: la contraseña no se guarda como texto', function () {
    Person::factory()->create(['password' => 'una frase muy larga']);

    $stored = (array) DB::table('people')->sole();

    expect(implode(' ', array_map(strval(...), $stored)))->not->toContain('una frase muy larga')
        ->and(Hash::check('una frase muy larga', $stored['password']))->toBeTrue();
});

test('RF-33: dos personas no comparten correo, aunque cambien las mayúsculas', function () {
    Person::factory()->create(['email' => 'leo@norte.example']);

    Person::factory()->create(['email' => 'LEO@Norte.example']);
})->throws(QueryException::class, 'people_email_unique');

test('RF-33: una organización con personas no se borra', function () {
    Person::factory()->create();

    Organization::query()->delete();
})->throws(QueryException::class, 'people_organization_id_foreign');

test('RF-33: los datos de ejemplo se pueden volver a cargar tras cambiar el nombre de una organización', function () {
    $this->seed(DatabaseSeeder::class);
    expect(Organization::query()->where('name', 'Organización Norte')->update(['name' => 'Norte']))->toBe(1);
    $organizations = Organization::count();

    $this->seed(DatabaseSeeder::class);

    expect(Organization::count())->toBe($organizations);
});

test('RF-33: los datos de ejemplo se pueden cargar dos veces sin repetirse', function () {
    $this->seed(DatabaseSeeder::class);
    $people = Person::count();
    $organizations = Organization::count();

    $this->seed(DatabaseSeeder::class);

    expect($people)->toBeGreaterThan(0)
        ->and(Person::count())->toBe($people)
        ->and(Organization::count())->toBe($organizations)
        ->and(Hash::check('holdby-de-ejemplo', Person::where('email', 'leo@norte.example')->sole()->password))->toBeTrue();
});

// Llevan una contraseña pública, también la de una cuenta que administra HoldBy.
test('RF-37: los datos de ejemplo solo se cargan en local y en pruebas', function (?string $environment) {
    config(['app.env' => $environment]);

    expect(fn () => $this->artisan('db:seed', ['--force' => true])->run())
        ->toThrow(RuntimeException::class, 'solo se cargan en local y en pruebas')
        ->and(Person::query()->count())->toBe(0)
        ->and(Organization::query()->count())->toBe(0);
})->with(['production', 'staging', 'Production', '', null]);

test('RF-37: en local los datos de ejemplo sí se cargan', function () {
    config(['app.env' => 'local']);

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    expect(Person::query()->count())->toBeGreaterThan(0);
});
