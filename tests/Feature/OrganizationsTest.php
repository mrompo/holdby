<?php

use App\Domain\Access\LinkEventType;
use App\Infrastructure\Access\ActivationLink;
use App\Infrastructure\Access\LinkEvent;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require_once __DIR__.'/../SignsIn.php';

/** @return array<string, string> */
function newOrganization(array $data = []): array
{
    return ['organization_name' => 'Tienda Norte', 'admin_name' => 'Vera Ejemplo', 'admin_email' => 'vera@tienda.example', ...$data];
}

/** Todo lo que esta pantalla puede cambiar. */
function everything(): array
{
    return array_map(
        fn (string $table): array => DB::table($table)->orderBy('id')->get()->map(fn (object $row) => (array) $row)->all(),
        ['organizations', 'people', 'activation_links', 'link_events'],
    );
}

test('CA-51: una organización se crea con su primer administrador', function () {
    $admin = holdByAdmin();
    $this->actingAs($admin)->get('/organizaciones')->assertOk()->assertSee('Todavía no hay organizaciones.');

    $response = $this->post('/organizaciones', newOrganization())->assertOk();
    $link = shownLink($response);

    $organization = Organization::query()->sole();
    $person = Person::findByEmail('vera@tienda.example');
    expect($organization->first_admin_id)->toBe($person->id)
        ->and($person->organization_id)->toBe($organization->id)
        ->and($person->is_organization_admin)->toBeTrue()
        ->and($person->is_holdby_admin)->toBeFalse()
        ->and($person->activated_at)->toBeNull();
    $this->get('/organizaciones')->assertSee('Tienda Norte')->assertSee('Vera Ejemplo')->assertDontSee(secretOf($link));
    auth()->logout();
    openLink($this, $link)->assertOk();
});

test('RF-36: una organización no se crea sin administrador', function (array $data, string $field, string $message) {
    $admin = holdByAdmin();
    $before = everything();

    $this->actingAs($admin)->from('/organizaciones')->post('/organizaciones', newOrganization($data))
        ->assertRedirect('/organizaciones');

    $this->get('/organizaciones')->assertSee('id="'.$field.'-error">'.$message, false);
    expect(everything())->toBe($before);
})->with([
    'sin nombre de quien administra' => [['admin_name' => ''], 'admin_name', 'Escribe el nombre de quien la administrará.'],
    'sin correo' => [['admin_email' => ''], 'admin_email', 'Escribe su correo.'],
    'con un correo que no lo es' => [['admin_email' => 'vera'], 'admin_email', 'Escribe un correo válido.'],
    'con un correo que ya tiene cuenta' => [['admin_email' => 'ADA@holdby.example'], 'admin_email', 'Ya hay una cuenta con ese correo.'],
    'sin nombre de organización' => [['organization_name' => '   '], 'organization_name', 'Escribe el nombre de la organización.'],
    'con un byte nulo' => [['organization_name' => "Tien\0da"], 'organization_name', 'Ese texto tiene caracteres que no se pueden usar.'],
    'con texto que no es UTF-8' => [['admin_name' => "Vera\xC3"], 'admin_name', 'Ese texto tiene caracteres que no se pueden usar.'],
    'con una lista en lugar de un texto' => [['organization_name' => ['Norte']], 'organization_name', 'Escribe el nombre de la organización.'],
]);

test('RF-36: la organización, su administrador y su enlace se crean a la vez o no se crean', function () {
    $admin = holdByAdmin();
    $before = everything();
    LinkEvent::creating(fn () => throw new RuntimeException('Falla al apuntar el enlace.'));

    $this->actingAs($admin)->post('/organizaciones', newOrganization())->assertServerError();

    expect(everything())->toBe($before);
});

test('RF-36: dos organizaciones no se llaman igual', function () {
    organizationWithAdmin('Tienda Norte');
    [$other] = organizationWithAdmin('Tienda Sur');
    $admin = holdByAdmin();
    $before = everything();
    $message = 'Ya hay una organización con ese nombre.';

    $this->actingAs($admin)->from('/organizaciones')->post('/organizaciones', newOrganization(['organization_name' => 'tienda norte']))
        ->assertRedirect('/organizaciones');
    $this->get('/organizaciones')->assertSee('id="organization_name-error">'.$message, false);
    $this->from('/organizaciones')->post("/organizaciones/{$other->id}", ['new_name' => 'TIENDA NORTE', 'current_name' => 'Tienda Sur'])
        ->assertRedirect('/organizaciones');

    $this->get('/organizaciones')->assertSee("id=\"new_name-{$other->id}-error\">{$message}", false);
    expect(everything())->toBe($before);
});

test('RF-36: quien administra HoldBy corrige el nombre de una organización', function () {
    [$organization] = organizationWithAdmin('Tienda Nrote');

    $this->actingAs(holdByAdmin())->post("/organizaciones/{$organization->id}", ['new_name' => 'Tienda Norte', 'current_name' => 'Tienda Nrote'])
        ->assertRedirect('/organizaciones');

    expect($organization->fresh()->name)->toBe('Tienda Norte');
    $this->get('/organizaciones')->assertSee('El nombre se ha cambiado.')->assertSee('Tienda Norte');
});

test('RF-36: quien administra HoldBy llega a las organizaciones', function () {
    holdByAdmin(['email' => 'leo@norte.example']);
    [$organization] = organizationWithAdmin('Tienda Norte', ['email' => 'vera@tienda.example']);
    Person::factory()->create(['organization_id' => $organization->id, 'name' => 'Nico Oculto', 'email' => 'nico@tienda.example']);

    signIn($this)->assertRedirect('/organizaciones');

    $this->get('/organizaciones')->assertOk()
        ->assertSee('<title>Organizaciones · HoldBy</title>', false)
        ->assertSee('Tienda Norte')->assertSee('Vera Ejemplo')->assertSee('vera@tienda.example')
        ->assertDontSee('Nico Oculto')->assertDontSee('nico@tienda.example');
    $this->get('/entrar')->assertRedirect('/organizaciones');
    $this->get('/')->assertSee('href="'.route('organizations').'">Abrir HoldBy</a>', false);
});

test('CA-65: quien administra HoldBy regenera el enlace de un administrador', function (bool $activated, int $hours) {
    $this->freezeSecond();
    [$organization, $person] = organizationWithAdmin(activated: $activated);
    $admin = holdByAdmin();
    $old = linkFor($person, $admin);

    $response = $this->actingAs($admin)
        ->post("/organizaciones/{$organization->id}/administradores/{$person->id}/enlace")->assertOk();
    $new = shownLink($response);

    $link = ActivationLink::query()->where('person_id', $person->id)->sole();
    $event = LinkEvent::query()->latest('id')->first();
    expect($link->expires_at->equalTo(now()->addHours($hours)))->toBeTrue()
        ->and([$event->type, $event->actor_id, $event->organization_id])->toBe([LinkEventType::Given, $admin->id, $organization->id])
        ->and($event->occurred_at->equalTo(now()))->toBeTrue();
    auth()->logout();
    openLink($this, $old)->assertNotFound();
    openLink($this, $new)->assertOk();
})->with(['sin activar' => [false, 168], 'ya activada' => [true, 48]]);

// Con la fila bloqueada: quien deja de administrar a la vez no llega a hacer el cambio.
test('RF-36: en cada cambio se comprueba, con la fila bloqueada, que se sigue administrando', function (string $uri, array $data) {
    [$organization, $person] = organizationWithAdmin(admin: ['email' => 'vera@tienda.example']);
    $admin = holdByAdmin();
    linkFor($person, $admin);
    $this->actingAs($admin);
    // En la base de datos ya no administra; la persona en memoria aún lo cree.
    DB::table('people')->where('id', $admin->id)->update(['is_holdby_admin' => false, 'organization_id' => $organization->id]);
    $before = everything();
    $locked = lockedRows();

    $this->post(strtr($uri, ['{organization}' => $organization->id, '{person}' => $person->id]), $data)->assertForbidden();

    expect($locked->getArrayCopy())->toContain(['people', [$admin->id], true])
        ->and(everything())->toBe($before);
})->with([
    'crear' => ['/organizaciones', ['organization_name' => 'Tienda Sur', 'admin_name' => 'Nico', 'admin_email' => 'nico@sur.example']],
    'cambiar el nombre' => ['/organizaciones/{organization}', ['new_name' => 'Otro', 'current_name' => 'Tienda Norte']],
    'regenerar el enlace' => ['/organizaciones/{organization}/administradores/{person}/enlace', []],
    'corregir el correo' => ['/organizaciones/{organization}/administradores/{person}/correo', ['email' => 'otra@tienda.example', 'current_email' => 'vera@tienda.example']],
]);

// Sin el bloqueo, quien activa la cuenta a la vez se cruza con el cambio.
test('RF-36: la persona se bloquea antes de tocar su enlace', function (string $action, array $data) {
    [$organization, $person] = organizationWithAdmin(admin: ['email' => 'vera@tienda.example']);
    $admin = holdByAdmin();
    $locked = lockedRows();
    $steps = lockOrder();

    $this->actingAs($admin)->post("/organizaciones/{$organization->id}/administradores/{$person->id}/{$action}", $data)->assertOk();

    expect($locked->getArrayCopy())->toContain(['people', [$organization->id, $person->id], true])
        // Dos bloqueos de personas (quien administra y la persona) antes de la primera escritura.
        ->and(array_slice($steps->getArrayCopy(), 0, 3))->toBe(['bloquear people', 'bloquear people', 'escribir activation_links']);
})->with([
    'al regenerar' => ['enlace', []],
    'al corregir el correo' => ['correo', ['email' => 'otra@tienda.example', 'current_email' => 'vera@tienda.example']],
]);

test('RF-36: si el primer administrador dejó de serlo, no se corrige su correo', function () {
    [$organization, $person] = organizationWithAdmin(admin: ['email' => 'vera@tienda.example']);
    // Quitar a un administrador llega en la fase 2: aquí queda como quedará.
    $person->update(['is_organization_admin' => false]);
    $admin = holdByAdmin();
    $before = everything();

    $this->actingAs($admin)->post("/organizaciones/{$organization->id}/administradores/{$person->id}/correo", ['email' => 'otra@tienda.example', 'current_email' => 'vera@tienda.example'])
        ->assertForbidden();

    expect(everything())->toBe($before);
});

test('RF-36: dos cambios a la vez no se pisan, el del correo, y no se da otro enlace', function () {
    [$organization, $person] = organizationWithAdmin(admin: ['email' => 'vrea@tienda.example']);
    $admin = holdByAdmin();
    $url = "/organizaciones/{$organization->id}/administradores/{$person->id}/correo";
    $this->actingAs($admin)->get('/organizaciones')->assertSee('name="current_email" value="vrea@tienda.example"', false);
    $this->post($url, ['email' => 'vera@tienda.example', 'current_email' => 'vrea@tienda.example'])->assertOk();
    $before = everything();

    // La segunda envía el formulario que abrió antes del primer cambio.
    $this->post($url, ['email' => 'otra@tienda.example', 'current_email' => 'vrea@tienda.example'])
        ->assertConflict()
        ->assertSee('Otra persona lo ha cambiado')
        ->assertSee('href="'.route('organizations').'"', false);

    expect(everything())->toBe($before);
});

test('RF-36: dos cambios a la vez no se pisan', function () {
    [$organization] = organizationWithAdmin('Tienda Nrote');
    $url = "/organizaciones/{$organization->id}";
    $this->actingAs(holdByAdmin())->get('/organizaciones')->assertSee('name="current_name" value="Tienda Nrote"', false);
    $this->post($url, ['new_name' => 'Tienda Norte', 'current_name' => 'Tienda Nrote'])->assertRedirect('/organizaciones');
    // Enviar dos veces lo mismo no es un conflicto.
    $this->post($url, ['new_name' => 'Tienda Norte', 'current_name' => 'Tienda Nrote'])->assertRedirect('/organizaciones');
    $before = everything();

    $this->post($url, ['new_name' => 'Norte', 'current_name' => 'Tienda Nrote'])
        ->assertConflict()->assertSee('Otra persona lo ha cambiado');

    expect(everything())->toBe($before);
});

test('RF-36: la base de datos no admite un administrador de organización sin organización', function () {
    holdByAdmin(['is_organization_admin' => true]);
})->throws(QueryException::class, 'people_organization_admin_check');

test('RF-04: la base de datos admite un solo enlace por persona', function () {
    [, $person] = organizationWithAdmin();
    linkFor($person);
    $link = ActivationLink::query()->sole();

    ActivationLink::query()->create([...$link->only(['person_id', 'given_by_id', 'expires_at']), 'token_hash' => str_repeat('a', 64)]);
})->throws(QueryException::class, 'activation_links_person_id_unique');

test('RF-04: el registro no apunta a una persona de otra organización', function () {
    [$north] = organizationWithAdmin('Tienda Norte');
    [, $south] = organizationWithAdmin('Tienda Sur');

    LinkEvent::query()->create([
        'organization_id' => $north->id,
        'person_id' => $south->id,
        'actor_id' => holdByAdmin()->id,
        'type' => LinkEventType::Given,
        'occurred_at' => now(),
    ]);
})->throws(QueryException::class, 'link_events_person_foreign');

test('CA-160: quien administra HoldBy corrige el correo del primer administrador', function () {
    $this->freezeSecond();
    [$organization, $person] = organizationWithAdmin(admin: ['email' => 'vrea@tienda.example']);
    $admin = holdByAdmin();
    $old = linkFor($person, $admin);
    $url = "/organizaciones/{$organization->id}/administradores/{$person->id}/correo";
    $this->actingAs($admin)->get('/organizaciones')->assertSee('action="'.url($url).'"', false);

    $response = $this->post($url, ['email' => 'vera@tienda.example', 'current_email' => 'vrea@tienda.example'])->assertOk();
    $new = shownLink($response);

    expect($person->fresh()->email)->toBe('vera@tienda.example')
        ->and(ActivationLink::query()->sole()->expires_at->equalTo(now()->addDays(7)))->toBeTrue()
        ->and(LinkEvent::query()->orderBy('id')->get()->map(fn (LinkEvent $event) => [$event->type, $event->actor_id])->all())->toBe([
            [LinkEventType::Given, $admin->id],
            [LinkEventType::EmailCorrected, $admin->id],
            [LinkEventType::Given, $admin->id],
        ]);
    $before = everything();
    $this->from('/organizaciones')->post($url, ['email' => 'ADA@holdby.example', 'current_email' => 'vera@tienda.example'])
        ->assertSessionHasErrors(['email' => 'Ya hay una cuenta con ese correo.'], null, "email-{$person->id}");
    expect(everything())->toBe($before);
    auth()->logout();
    openLink($this, $old)->assertNotFound();
    openLink($this, $new)->assertOk();
});

// El registro no se puede borrar: no se apunta una corrección que no corrige nada.
test('CA-160: guardar el mismo correo no cambia el enlace ni apunta nada', function (string $email) {
    [$organization, $person] = organizationWithAdmin(admin: ['email' => 'vera@tienda.example']);
    $admin = holdByAdmin();
    linkFor($person, $admin);
    $before = everything();

    $this->actingAs($admin)->post("/organizaciones/{$organization->id}/administradores/{$person->id}/correo", ['email' => $email, 'current_email' => 'vera@tienda.example'])
        ->assertRedirect('/organizaciones');

    $this->get('/organizaciones')->assertSee('Es el correo que ya tiene. Para darle otro enlace, usa «Regenerar enlace».');
    expect(everything())->toBe($before);
})->with(['vera@tienda.example', 'VERA@Tienda.Example']);

test('CA-161: activada la cuenta, ya no se corrige', function (array $state) {
    [$organization, $person] = organizationWithAdmin(activated: true);
    // Desactivarla llega en la fase 2: aquí queda como queda al volver a activarla.
    $person->update($state);
    $admin = holdByAdmin();
    linkFor($person, $admin);
    $url = "/organizaciones/{$organization->id}/administradores/{$person->id}/correo";
    $before = everything();

    $this->actingAs($admin)->get('/organizaciones')->assertDontSee('action="'.url($url).'"', false);
    $this->from('/organizaciones')->post($url, ['email' => 'otra@tienda.example'])
        ->assertRedirect('/organizaciones')
        ->assertSessionHasErrors(['email' => 'Esta cuenta ya se ha activado: su correo no se puede cambiar.'], null, "email-{$person->id}");

    expect(everything())->toBe($before);
})->with(['activada' => [[]], 'activada y ahora sin activar' => [['activated_at' => null]]]);

test('RF-36: quien administra HoldBy no corrige el correo de otro administrador', function () {
    [$organization] = organizationWithAdmin(activated: true);
    $second = Person::factory()->organizationAdmin()->unactivated()->create(['organization_id' => $organization->id]);
    $admin = holdByAdmin();
    $before = everything();

    $this->actingAs($admin)->post("/organizaciones/{$organization->id}/administradores/{$second->id}/correo", ['email' => 'otra@tienda.example'])
        ->assertForbidden();

    expect(everything())->toBe($before);
});

test('RF-36: quien administra HoldBy no regenera otros enlaces', function () {
    [$organization, $orgAdmin] = organizationWithAdmin(activated: true);
    // Alguien sin administrar y alguien que ha dejado de hacerlo son lo mismo en los datos.
    $member = Person::factory()->unactivated()->create(['organization_id' => $organization->id]);
    $link = linkFor($member, $orgAdmin);
    $admin = holdByAdmin();
    $before = everything();

    $this->actingAs($admin)->post("/organizaciones/{$organization->id}/administradores/{$member->id}/enlace")->assertForbidden();

    expect(everything())->toBe($before);
    auth()->logout();
    openLink($this, $link)->assertOk();
});

test('RF-36: una persona de otra organización no existe en esta', function (string $action) {
    [$north] = organizationWithAdmin('Tienda Norte');
    [, $south] = organizationWithAdmin('Tienda Sur');
    $admin = holdByAdmin();
    $before = everything();

    $this->actingAs($admin)->post("/organizaciones/{$north->id}/administradores/{$south->id}/{$action}", ['email' => 'otra@tienda.example'])
        ->assertNotFound();

    expect(everything())->toBe($before);
})->with(['enlace', 'correo']);

test('RF-36: una dirección con un número imposible no existe', function (string $uri) {
    $this->actingAs(holdByAdmin())->post($uri)->assertNotFound();
})->with(['/organizaciones/99999999999999999999', '/organizaciones/999999', '/organizaciones/abc/administradores/1/enlace']);

test('CA-154: quien administra una organización no ve las demás', function (string $method, string $uri) {
    [, $orgAdmin] = organizationWithAdmin('Tienda Norte', activated: true);
    [$other, $otherAdmin] = organizationWithAdmin('Tienda Sur', ['email' => 'nico@sur.example', 'name' => 'Nico Ejemplo']);
    $before = everything();
    $uri = strtr($uri, ['{organization}' => $other->id, '{person}' => $otherAdmin->id]);

    $this->actingAs($orgAdmin)->call($method, $uri, newOrganization(['new_name' => 'Otro nombre', 'email' => 'x@tienda.example']))
        ->assertForbidden()
        ->assertDontSee('Tienda Sur')->assertDontSee('nico@sur.example')->assertDontSee('Nico Ejemplo');

    expect(everything())->toBe($before);
})->with([
    ['GET', '/organizaciones'],
    ['POST', '/organizaciones'],
    ['POST', '/organizaciones/{organization}'],
    ['POST', '/organizaciones/999999'],
    ['POST', '/organizaciones/{organization}/administradores/{person}/enlace'],
    ['POST', '/organizaciones/{organization}/administradores/{person}/correo'],
]);

test('RF-36: la base de datos no deja administrar HoldBy y pertenecer a una organización, ni ninguna de las dos', function (bool $holdBy, bool $member) {
    $organization = Organization::factory()->create();

    Person::factory()->create(['is_holdby_admin' => $holdBy, 'organization_id' => $member ? $organization->id : null]);
})->with(['las dos' => [true, true], 'ninguna' => [false, false]])->throws(QueryException::class, 'people_level_check');

test('RF-36: la base de datos no admite dos nombres iguales', function () {
    Organization::factory()->create(['name' => 'Tienda Norte']);

    Organization::factory()->create(['name' => 'tienda norte']);
})->throws(QueryException::class, 'organizations_name_unique');

test('RF-36: el primer administrador es de su organización', function () {
    [, $person] = organizationWithAdmin('Tienda Norte');

    Organization::factory()->create(['name' => 'Tienda Sur', 'first_admin_id' => $person->id]);
})->throws(QueryException::class, 'organizations_first_admin_foreign');

test('CA-52: quien administra HoldBy no abre «Mis proyectos»', function () {
    $this->actingAs(holdByAdmin())->get('/proyectos')->assertForbidden()
        ->assertSee('Tu cuenta no puede ver esta página ni hacer esto.')
        ->assertDontSee('Todavía no estás en ningún proyecto.');
});

test('RF-36: quien administra HoldBy pidió «Mis proyectos» antes de entrar y llega a las organizaciones', function (string $uri) {
    holdByAdmin(['email' => 'leo@norte.example']);
    $this->get($uri)->assertRedirect('/entrar');

    signIn($this)->assertRedirect('/organizaciones');
})->with(['/proyectos', '/proyectos?pagina=2', '/proyectos/', '/%70royectos', '/proyectos/1', '/%70royectos/1/']);

test('RF-36: un nombre de más de 100 caracteres se rechaza', function () {
    [$organization] = organizationWithAdmin('Tienda Norte');
    $long = str_repeat('a', 101);
    $this->actingAs(holdByAdmin());
    $before = everything();

    $this->post('/organizaciones', newOrganization(['organization_name' => $long]))
        ->assertSessionHasErrors(['organization_name' => 'Es demasiado largo.'], null, 'create');
    $this->post('/organizaciones', newOrganization(['admin_name' => $long]))
        ->assertSessionHasErrors(['admin_name' => 'Es demasiado largo.'], null, 'create');
    $this->post("/organizaciones/{$organization->id}", ['new_name' => $long, 'current_name' => 'Tienda Norte'])
        ->assertSessionHasErrors(['new_name' => 'Es demasiado largo.'], null, "rename-{$organization->id}");
    expect(everything())->toBe($before);

    $this->post('/organizaciones', newOrganization(['organization_name' => str_repeat('a', 100)]))->assertOk();
});

test('RNF-01: sin permiso se explica en español', function () {
    [, $orgAdmin] = organizationWithAdmin(activated: true);

    $this->actingAs($orgAdmin)->get('/organizaciones')->assertForbidden()
        ->assertSee('Sin permiso')
        ->assertSee('href="'.route('home').'"', false);
});

// Quien tenía la cuenta ya había pasado la autenticación cuando se le cambió la contraseña.
test('RF-37: lo que se pide mientras se recupera la cuenta no se aplica', function (string $uri, array $data) {
    [$organization, $person] = organizationWithAdmin(admin: ['email' => 'vera@tienda.example']);
    $admin = holdByAdmin();
    linkFor($person, $admin);
    $this->actingAs($admin);
    // La petición lleva la cuenta como se autenticó; la recuperación cambia la contraseña antes del bloqueo.
    DB::table('people')->where('id', $admin->id)->update(['password' => Hash::make('una frase nueva larga')]);
    $before = everything();

    $this->post(strtr($uri, ['{organization}' => $organization->id, '{person}' => $person->id]), $data)->assertForbidden();

    expect(everything())->toBe($before);
})->with([
    'crear' => ['/organizaciones', ['organization_name' => 'Tienda Sur', 'admin_name' => 'Nico', 'admin_email' => 'nico@sur.example']],
    'cambiar el nombre' => ['/organizaciones/{organization}', ['new_name' => 'Otro', 'current_name' => 'Tienda Norte']],
    'regenerar el enlace' => ['/organizaciones/{organization}/administradores/{person}/enlace', []],
    'corregir el correo' => ['/organizaciones/{organization}/administradores/{person}/correo', ['email' => 'otra@tienda.example', 'current_email' => 'vera@tienda.example']],
]);

test('RF-36: al cambiar el nombre se bloquea la organización', function () {
    [$organization] = organizationWithAdmin('Tienda Norte');
    $locked = lockedRows();

    $this->actingAs(holdByAdmin())->post("/organizaciones/{$organization->id}", ['new_name' => 'Norte', 'current_name' => 'Tienda Norte'])
        ->assertRedirect('/organizaciones');

    expect($locked->getArrayCopy())->toContain(['organizations', [$organization->id], true]);
});

test('RF-36: un valor visto que no es un texto da un error de validación', function (string $uri, string $seen, array $data, string $bag, string $field) {
    [$organization, $person] = organizationWithAdmin();
    $admin = holdByAdmin();
    $ids = ['{organization}' => $organization->id, '{person}' => $person->id];
    $this->actingAs($admin);
    $before = everything();

    $this->post(strtr($uri, $ids), [...$data, $seen => ['x']])
        ->assertRedirect('/organizaciones')
        ->assertSessionHasErrors([$field => 'No se ha podido comprobar qué había antes. Vuelve a enviar el formulario.'], null, strtr($bag, $ids));

    expect(everything())->toBe($before);
})->with([
    'el nombre' => ['/organizaciones/{organization}', 'current_name', ['new_name' => 'Otro'], 'rename-{organization}', 'new_name'],
    'el correo' => ['/organizaciones/{organization}/administradores/{person}/correo', 'current_email', ['email' => 'otra@tienda.example'], 'email-{person}', 'email'],
]);

test('RF-04: la base de datos no admite una cuenta activada sin primera activación', function () {
    person(['activated_at' => now(), 'first_activated_at' => null]);
})->throws(QueryException::class, 'people_activation_check');
