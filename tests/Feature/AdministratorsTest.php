<?php

use App\Application\Access\SetUpHoldByAdmin;
use App\Domain\Access\LinkEventType;
use App\Infrastructure\Access\ActivationLink;
use App\Infrastructure\Access\LinkEvent;
use App\Infrastructure\Access\OrganizationPeople;
use App\Infrastructure\Access\Person;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require_once __DIR__.'/../SignsIn.php';

const ONLY_ADMIN = 'Es la única persona que administra con la cuenta activada. Antes nombra a otra y espera a que active la suya.';

/** Lo que otra petición ya ha guardado cuando llega la nuestra: deja de administrar o se desactiva. */
function alreadyApplied(Person $person, string $change): void
{
    DB::table('people')->where('id', $person->id)->update($change === 'desactivar'
        ? ['is_organization_admin' => false, 'activated_at' => null, 'password' => null, 'deactivated_at' => now()]
        : ['is_organization_admin' => false]);
}

test('CA-63: un administrador nombra a otro', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization);
    $legal = area($organization, 'Legal', $person);
    $before = $person->fresh()->only(['name', 'email', 'password', 'is_holdby_admin', 'organization_id']);

    $this->actingAs($admin)->post("/personas/{$person->id}/administracion", ['admin' => '1'])
        ->assertRedirect("/personas/{$person->id}");

    expect($person->fresh()->is_organization_admin)->toBeTrue()
        // No cambia nada más: administrar no da permisos sobre los proyectos.
        ->and($person->fresh()->only(array_keys($before)))->toBe($before)
        ->and(areaNames($person))->toBe(['Legal']);

    foreach ([$admin, $person->fresh()] as $who) {
        asPerson($this, $who)->get('/areas')->assertOk();
        $this->get('/personas')->assertOk();
        $this->post("/areas/{$legal->id}", ['new_name' => 'Legal', 'current_name' => 'Legal'])->assertRedirect('/areas');
    }
});

test('RF-38: quien deja de administrar pierde el permiso al momento', function () {
    [$organization, $first] = orgAdmin();
    $second = member($organization, ['email' => 'leo@norte.example'], admin: true);
    $legal = area($organization, 'Legal', $second);
    $one = device($this);
    $two = device($this);
    $one('POST', '/entrar/password', ['email' => $first->email, 'password' => 'contraseña-de-prueba'])->assertRedirect('/proyectos');
    $two('POST', '/entrar/password', credentials())->assertRedirect('/proyectos');
    $two('GET', '/personas')->assertOk();

    $one('POST', "/personas/{$second->id}/administracion", ['admin' => '0'])->assertRedirect("/personas/{$second->id}");

    $two('POST', '/areas', ['name' => 'Diseño'])->assertForbidden();
    $two('GET', '/personas')->assertForbidden();
    // Conserva su cuenta, sus áreas y sus proyectos.
    $two('GET', '/proyectos')->assertOk();
    expect($second->fresh()->activated_at)->not->toBeNull()
        ->and(areaNames($second))->toBe(['Legal'])
        ->and($organization->administrators()->pluck('id')->all())->toBe([$first->id])
        ->and($legal->fresh())->not->toBeNull();
});

test('RF-38: quien se quita la administración a sí misma llega a sus proyectos', function () {
    [$organization, $first] = orgAdmin();
    member($organization, admin: true);

    $this->actingAs($first)->post("/personas/{$first->id}/administracion", ['admin' => '0'])->assertRedirect('/proyectos');

    expect($first->fresh()->is_organization_admin)->toBeFalse();
});

test('CA-33: siempre queda un administrador', function () {
    [$organization, $admin] = orgAdmin();
    member($organization);
    $this->actingAs($admin);
    $before = everythingAdministered();

    $this->post("/personas/{$admin->id}/administracion", ['admin' => '0'])
        ->assertRedirect("/personas/{$admin->id}");

    $this->get("/personas/{$admin->id}")->assertSee(ONLY_ADMIN);
    expect(everythingAdministered())->toBe($before);
});

test('CA-33: un administrador sin activar no cuenta', function () {
    [$organization, $admin] = orgAdmin();
    member($organization, admin: true, activated: false);
    $this->actingAs($admin);
    $before = everythingAdministered();

    $this->post("/personas/{$admin->id}/administracion", ['admin' => '0'])
        ->assertSessionHasErrors(['admin' => ONLY_ADMIN], null, 'administration');

    expect(everythingAdministered())->toBe($before);
});

test('CA-33: dos administradores no se quitan a la vez', function () {
    [$organization, $first] = orgAdmin();
    $second = member($organization, admin: true);
    $this->actingAs($second);
    // La primera ya le ha quitado a la segunda: la petición de la segunda llegó con el permiso anterior.
    alreadyApplied($second, 'quitar');
    $before = everythingAdministered();

    $this->post("/personas/{$first->id}/administracion", ['admin' => '0'])->assertForbidden();

    expect(everythingAdministered())->toBe($before)
        ->and($first->fresh()->is_organization_admin)->toBeTrue();
});

// Un solo orden para todas las acciones: la organización, sus personas por identificador y los enlaces.
test('RF-38: cada cambio de un administrador bloquea en el mismo orden', function (string $uri, array $data, bool $inactive) {
    [$organization, $admin] = orgAdmin();
    $person = member($organization, ['email' => 'nico@tienda.example'], admin: true);
    $legal = area($organization, 'Legal');
    if ($inactive) {
        alreadyApplied($person, 'desactivar');
    }
    $this->actingAs($admin);
    $locked = lockedRows();

    $this->post(strtr($uri, ['{person}' => $person->id, '{area}' => $legal->id]), $data)->assertSessionHasNoErrors();

    $rows = $locked->getArrayCopy();
    expect(array_slice($rows, 0, 2))->toBe([
        ['organizations', [$organization->id], true],
        ['people', [$organization->id], true],
    ]);
})->with([
    'crear un área' => ['/areas', ['name' => 'Diseño'], false],
    'renombrar un área' => ['/areas/{area}', ['new_name' => 'Diseño', 'current_name' => 'Legal'], false],
    'crear una persona' => ['/personas', ['name' => 'Nico', 'email' => 'nico@sur.example'], false],
    'corregir sus datos' => ['/personas/{person}/datos', ['name' => 'Otro', 'email' => 'nico@tienda.example', 'current_name' => 'Nico Ejemplo', 'current_email' => 'nico@tienda.example'], false],
    'sus áreas' => ['/personas/{person}/areas', [], false],
    'quitar la administración' => ['/personas/{person}/administracion', ['admin' => '0'], false],
    'regenerar el enlace' => ['/personas/{person}/enlace', [], false],
    'desactivar' => ['/personas/{person}/desactivar', [], false],
    'volver a activar' => ['/personas/{person}/activar', [], true],
]);

test('RF-38: lo que se pide tras perder el permiso o con la contraseña anterior no se aplica', function (string $uri, array $data, string $lost) {
    [$organization, $admin] = orgAdmin(admin: ['name' => 'Vera Ejemplo']);
    member($organization, admin: true);
    $person = member($organization, activated: false);
    $legal = area($organization, 'Legal');
    linkFor($person, $admin);
    if (str_ends_with($uri, '/activar')) {
        alreadyApplied($person, 'desactivar');
    }
    $this->actingAs($admin);
    // La petición lleva la cuenta como se autenticó; el cambio llega antes de los bloqueos.
    match ($lost) {
        'el permiso' => alreadyApplied($admin, 'quitar'),
        'la contraseña' => DB::table('people')->where('id', $admin->id)->update(['password' => Hash::make('una frase nueva larga')]),
    };
    $before = everythingAdministered();

    $this->post(strtr($uri, ['{person}' => $person->id, '{area}' => $legal->id]), $data)->assertForbidden();

    expect(everythingAdministered())->toBe($before);
})->with([
    'crear un área' => ['/areas', ['name' => 'Diseño']],
    'renombrar un área' => ['/areas/{area}', ['new_name' => 'Diseño', 'current_name' => 'Legal']],
    'crear una persona' => ['/personas', ['name' => 'Nico', 'email' => 'nico@sur.example']],
    'corregir sus datos' => ['/personas/{person}/datos', ['name' => 'Otro', 'email' => 'x@tienda.example']],
    'sus áreas' => ['/personas/{person}/areas', []],
    'nombrar' => ['/personas/{person}/administracion', ['admin' => '1']],
    'regenerar el enlace' => ['/personas/{person}/enlace', []],
    'desactivar' => ['/personas/{person}/desactivar', []],
    'volver a activar' => ['/personas/{person}/activar', []],
])->with(['el permiso', 'la contraseña']);

test('CA-155: al dejar de administrar, el enlace de HoldBy deja de valer', function () {
    [$organization, $admin] = orgAdmin();
    $other = member($organization, admin: true);
    $link = linkFor($other, holdByAdmin());
    $password = $other->password;

    $this->actingAs($admin)->post("/personas/{$other->id}/administracion", ['admin' => '0']);

    auth()->logout();
    openLink($this, $link)->assertNotFound()->assertSee(DEAD);
    choosePassword($this, $link, ['password' => 'una frase bien larga', 'password_confirmation' => 'una frase bien larga'])
        ->assertNotFound()->assertSee(DEAD);
    expect($other->fresh()->password)->toBe($password);
});

const DEAD = 'Este enlace ya no vale.';

test('RF-38: al dejar de administrar, el enlace que le dio otra persona de su organización sigue valiendo', function () {
    [$organization, $admin] = orgAdmin();
    $other = member($organization, admin: true);
    $link = linkFor($other, $admin);

    $this->actingAs($admin)->post("/personas/{$other->id}/administracion", ['admin' => '0']);

    auth()->logout();
    openLink($this, $link)->assertOk();
});

test('RF-38: al dejar de administrar o desactivarse, los enlaces que dio dejan de valer', function (string $uri, array $data) {
    [$organization, $admin] = orgAdmin();
    $other = member($organization, admin: true);
    $person = member($organization);
    $own = linkFor($admin, $other);
    $third = linkFor($person, $other);
    $unrelated = member($organization, activated: false);
    $kept = linkFor($unrelated, $admin);
    $passwords = Person::query()->whereIn('id', [$admin->id, $person->id])->orderBy('id')->pluck('password')->all();

    $this->actingAs($admin)->post("/personas/{$other->id}/{$uri}", $data)->assertRedirect("/personas/{$other->id}");

    auth()->logout();
    foreach ([$own, $third] as $link) {
        openLink($this, $link)->assertNotFound()->assertSee(DEAD);
        choosePassword($this, $link, ['password' => 'una frase bien larga', 'password_confirmation' => 'una frase bien larga'])->assertNotFound();
    }
    openLink($this, $kept)->assertOk();
    expect(Person::query()->whereIn('id', [$admin->id, $person->id])->orderBy('id')->pluck('password')->all())->toBe($passwords);
})->with(['al quitarle la administración' => ['administracion', ['admin' => '0']], 'al desactivarse' => ['desactivar', []]]);

test('RF-38: dar un enlace a la vez que se deja de administrar', function (string $change) {
    [$organization, $admin] = orgAdmin();
    $other = member($organization, admin: true);
    $person = member($organization, activated: false);
    $old = linkFor($person, $admin);

    // El cambio llega antes: la petición de quien regenera se rechaza y el enlace sigue igual.
    $this->actingAs($other);
    alreadyApplied($other, $change);
    $before = everythingAdministered();
    $this->post("/personas/{$person->id}/enlace")->assertForbidden();
    expect(everythingAdministered())->toBe($before);

    // El enlace llega antes: deja de valer con el cambio.
    DB::table('people')->where('id', $other->id)->update([
        'is_organization_admin' => true, 'activated_at' => now(), 'deactivated_at' => null, 'password' => $other->password,
    ]);
    $new = shownLink(asPerson($this, $other->fresh())->post("/personas/{$person->id}/enlace")->assertOk());
    asPerson($this, $admin)->post("/personas/{$other->id}/".($change === 'quitar' ? 'administracion' : 'desactivar'), ['admin' => '0']);

    expect(ActivationLink::query()->where('person_id', $person->id)->exists())->toBeFalse();
    auth()->logout();
    openLink($this, $new)->assertNotFound();
    openLink($this, $old)->assertNotFound();
})->with(['quitar', 'desactivar']);

test('RF-38: cada enlace anulado al dejar de administrar queda apuntado', function () {
    $this->travelTo('2026-01-15 10:00:00');
    [$organization, $admin] = orgAdmin();
    $other = member($organization, admin: true);
    $holdBy = holdByAdmin();
    linkFor($other, $holdBy);
    $newcomer = member($organization, activated: false);
    $active = member($organization);
    linkFor($newcomer, $other);
    linkFor($active, $other);

    $this->actingAs($admin)->post("/personas/{$other->id}/administracion", ['admin' => '0'])->assertRedirect("/personas/{$other->id}");

    $events = LinkEvent::query()->where('type', LinkEventType::Revoked)->orderBy('person_id')->get();
    expect($events->map(fn (LinkEvent $event) => [$event->organization_id, $event->person_id, $event->actor_id])->all())->toBe([
        [$organization->id, $other->id, $holdBy->id],
        [$organization->id, $newcomer->id, $other->id],
        [$organization->id, $active->id, $other->id],
    ])->and($events->every(fn (LinkEvent $event) => $event->occurred_at->equalTo(now())))->toBeTrue();
    $page = $this->get('/personas')->assertOk()->getContent();
    preg_match_all('#<li[^>]*data-person="(\d+)".*?</li>#s', $page, $found);
    $rows = array_combine(array_map(intval(...), $found[1]), $found[0]);
    foreach ([$other, $newcomer, $active] as $person) {
        expect($rows[$person->id])->toContain('Enlace anulado');
    }
    expect($rows[$admin->id])->not->toContain('Enlace anulado');
});

test('RF-38: si la anulación no se puede apuntar, no se le quita la administración', function () {
    [$organization, $admin] = orgAdmin();
    $other = member($organization, admin: true);
    $link = linkFor(member($organization, activated: false), $other);
    $this->actingAs($admin);
    $before = everythingAdministered();
    LinkEvent::creating(function (LinkEvent $event): void {
        if ($event->type === LinkEventType::Revoked) {
            throw new RuntimeException('Falla al apuntar la anulación.');
        }
    });

    $this->post("/personas/{$other->id}/administracion", ['admin' => '0'])->assertServerError();

    expect(everythingAdministered())->toBe($before);
    auth()->logout();
    openLink($this, $link)->assertOk();
});

// El modo importa tanto como el orden: con «for update» sobre la organización, apuntar un enlace con solo
// su persona bloqueada se quedaría esperando, y sin ordenar las personas, dos cambios podrían cruzarse.
test('RF-38: la organización se bloquea sin su clave y sus personas, por identificador', function () {
    [$organization] = orgAdmin();
    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    DB::transaction(fn () => app(OrganizationPeople::class)->lock($organization->id));

    expect($queries)->toBe([
        'select * from "organizations" where "organizations"."id" = ? limit 1 for no key update',
        'select * from "people" where "organization_id" = ? order by "id" asc for update',
    ]);
});

// Anular al quitar la administración apunta a nombre de quien dio el enlace, que puede ser HoldBy, y eso
// pide su clave: con «for update» en su fila, las dos peticiones se quedarían esperándose.
test('RF-38: quien administra HoldBy se bloquea sin su clave, para que se pueda apuntar a su nombre', function (string $action) {
    $holdBy = holdByAdmin(['email' => 'ada@holdby.example']);
    [$organization, $admin] = organizationWithAdmin('Tienda Sur');
    $locks = [];
    DB::listen(function ($query) use (&$locks): void {
        if (preg_match('/from "people".* (for (?:no key )?update)$/', $query->sql, $found) === 1) {
            $locks[] = [$query->sql, $found[1]];
        }
    });

    match ($action) {
        'dar un enlace' => $this->actingAs($holdBy)->post("/organizaciones/{$organization->id}/administradores/{$admin->id}/enlace")->assertOk(),
        'recuperar su cuenta por consola' => app(SetUpHoldByAdmin::class)->handle('ada@holdby.example', 'Ada', 'una frase bien larga', recover: true),
    };

    // El primero es el de su propia fila.
    expect($locks[0][1])->toBe('for no key update');
})->with(['dar un enlace', 'recuperar su cuenta por consola']);
