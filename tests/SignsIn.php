<?php

// Ayudas para las pruebas de la entrada.

use App\Console\Terminal;
use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

function person(array $attributes = []): Person
{
    return Person::factory()->create(['name' => 'Leo', 'email' => 'leo@norte.example', ...$attributes]);
}

/** @param array<string, string> $data */
function signIn(TestCase $test, array $data = [], string $from = '192.0.2.1'): TestResponse
{
    return $test->withServerVariables(['REMOTE_ADDR' => $from])->post('/entrar/password', [
        'email' => 'leo@norte.example',
        'password' => 'contraseña-de-prueba',
        ...$data,
    ]);
}

/**
 * Un navegador aparte: guarda su propia cookie de sesión. Sin esto, la sesión pasa de una petición a otra
 * en la memoria de la prueba y no se comprobaría ni cuándo caduca ni qué equipo la cierra.
 */
function device(TestCase $test): Closure
{
    config(['session.driver' => 'database']);
    $cookie = '';

    return function (string $method, string $uri, array $data = []) use ($test, &$cookie) {
        app('auth')->forgetGuards();
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');
        app()->forgetInstance('redirect');
        app('cookie')->flushQueuedCookies();

        $name = config('session.cookie');
        $test->withCookie($name, $cookie);
        $response = $method === 'GET' ? $test->get($uri) : $test->post($uri, $data);
        $cookie = $response->getCookie($name)?->getValue() ?? $cookie;

        return $response;
    };
}

/** Quien administra HoldBy: no pertenece a ninguna organización. */
function holdByAdmin(array $attributes = []): Person
{
    return Person::factory()->holdByAdmin()->create(['name' => 'Ada Ejemplo', 'email' => 'ada@holdby.example', ...$attributes]);
}

/** Una organización con su primer administrador, que aún no ha activado la cuenta salvo que se diga. */
function organizationWithAdmin(string $name = 'Tienda Norte', array $admin = [], bool $activated = false): array
{
    $organization = Organization::factory()->create(['name' => $name]);
    $factory = Person::factory()->organizationAdmin();
    $person = ($activated ? $factory : $factory->unactivated())->create([
        'organization_id' => $organization->id,
        'name' => 'Vera Ejemplo',
        'email' => Str::slug($name).'@tienda.example',
        ...$admin,
    ]);
    $organization->update(['first_admin_id' => $person->id]);

    return [$organization, $person];
}

/** Da un enlace como lo haría quien gestiona a la persona, y devuelve su ruta, con el secreto detrás de la almohadilla. */
function linkFor(Person $person, ?Person $giver = null): string
{
    $giver ??= holdByAdminOrExisting();
    $link = DB::transaction(fn () => app(ActivationLinks::class)->issue($person, $giver));

    return '/activar#'.$link->token;
}

function holdByAdminOrExisting(): Person
{
    return Person::query()->where('is_holdby_admin', true)->first() ?? holdByAdmin();
}

/** La ruta del enlace que enseña una página. */
function shownLink(TestResponse $response): string
{
    preg_match('~/activar#[0-9a-f]{64}~', (string) $response->getContent(), $found);

    return $found[0] ?? throw new RuntimeException('La página no enseña ningún enlace.');
}

/** Lo que hay que mantener en secreto de un enlace. */
function secretOf(string $link): string
{
    return substr((string) strrchr($link, '#'), 1);
}

/** Abre un enlace: el secreto va en el cuerpo, como lo envía la página de activación. */
function openLink(TestCase $test, string $link): TestResponse
{
    return $test->post('/activar/enlace', ['link' => $link]);
}

/**
 * Envía la contraseña elegida con un enlace.
 *
 * @param  array<string, mixed>  $data
 */
function choosePassword(TestCase $test, string $link, array $data): TestResponse
{
    return $test->post('/activar/contrasena', ['link' => secretOf($link), ...$data]);
}

/** Las pruebas no corren en un terminal de verdad: se dice si lo hay. */
function withTerminal(bool $canHideInput = true): void
{
    app()->instance(Terminal::class, new class($canHideInput) implements Terminal
    {
        public function __construct(private readonly bool $canHideInput) {}

        public function canHideInput(): bool
        {
            return $this->canHideInput;
        }
    });
}

/**
 * Las consultas que bloquean filas a partir de ahora, con la tabla y si iban dentro de una transacción
 * de la app (la prueba ya abre una).
 *
 * @return ArrayObject<int, array{string, array<mixed>, bool}>
 */
function lockedRows(): ArrayObject
{
    $locked = new ArrayObject;
    DB::listen(function ($query) use ($locked): void {
        if (preg_match('/ for (no key )?update$/', $query->sql) === 1 && preg_match('/from "(\w+)"/', $query->sql, $table) === 1) {
            $locked[] = [$table[1], $query->bindings, DB::transactionLevel() > 1];
        }
    });

    return $locked;
}

/** @return array<string, string> */
function credentials(): array
{
    return ['email' => 'leo@norte.example', 'password' => 'contraseña-de-prueba'];
}

/**
 * Lo que se hace, en orden, sobre las personas y sus enlaces a partir de ahora: bloquear una tabla o
 * escribir en los enlaces.
 *
 * @return ArrayObject<int, string>
 */
function lockOrder(): ArrayObject
{
    $steps = new ArrayObject;
    DB::listen(function ($query) use ($steps): void {
        if (preg_match('/ for (no key )?update$/', $query->sql) === 1 && preg_match('/from "(\w+)"/', $query->sql, $table) === 1) {
            $steps[] = "bloquear {$table[1]}";
        } elseif (preg_match('/^(?:insert into|delete from|update) "activation_links"/', $query->sql) === 1) {
            $steps[] = 'escribir activation_links';
        }
    });

    return $steps;
}

/** El administrador de una organización, con la cuenta activada. */
function orgAdmin(string $name = 'Tienda Norte', array $admin = []): array
{
    return organizationWithAdmin($name, $admin, activated: true);
}

/** Otra persona de la organización, activada salvo que se diga con su estado. */
function member(Organization $organization, array $attributes = [], bool $activated = true, bool $admin = false): Person
{
    $factory = Person::factory();
    $factory = $activated ? $factory : $factory->unactivated();
    $factory = $admin ? $factory->organizationAdmin() : $factory;

    return $factory->create(['organization_id' => $organization->id, 'name' => 'Nico Ejemplo', ...$attributes]);
}

function area(Organization $organization, string $name, Person ...$people): Area
{
    $area = Area::query()->create(['organization_id' => $organization->id, 'name' => $name]);
    $area->people()->attach(array_map(fn (Person $person): int => $person->id, $people), ['organization_id' => $organization->id]);

    return $area;
}

/** @return list<string> Los nombres de sus áreas, en orden. */
function areaNames(Person $person): array
{
    return $person->areas()->orderBy('name')->pluck('name')->all();
}

/** Todo lo que se puede cambiar al administrar una organización. */
function everythingAdministered(): array
{
    return array_map(
        fn (array $table): array => DB::table($table[0])->orderByRaw($table[1])->get()->map(fn (object $row) => (array) $row)->all(),
        [
            ['organizations', 'id'], ['people', 'id'], ['areas', 'id'], ['area_person', 'area_id, person_id'],
            ['activation_links', 'id'], ['link_events', 'id'],
        ],
    );
}

/** Entra con otra cuenta como desde su propio navegador, sin lo que guardó la sesión de la anterior. */
function asPerson(TestCase $test, Person $person): TestCase
{
    $test->flushSession();

    return $test->actingAs($person);
}
