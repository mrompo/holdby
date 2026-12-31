<?php

use App\Domain\Access\LinkEventType;
use App\Infrastructure\Access\ActivationLink;
use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\LinkEvent;
use App\Infrastructure\Access\Person;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../SignsIn.php';

/** @return array<string, mixed> */
function newPerson(array $data = []): array
{
    return ['name' => 'Nico Ejemplo', 'email' => 'nico@tienda.example', ...$data];
}

/** @return array<string, string> */
function editOf(Person $person, array $data = []): array
{
    return ['name' => $person->name, 'email' => $person->email, 'current_name' => $person->name, 'current_email' => $person->email, ...$data];
}

test('RF-01: una persona puede no estar en ninguna área', function () {
    [$organization, $admin] = orgAdmin();
    $this->actingAs($admin)->get('/personas')->assertOk()->assertSee('<title>Personas · HoldBy</title>', false);

    $response = $this->post('/personas', newPerson())->assertOk();

    $person = Person::findByEmail('nico@tienda.example');
    expect([$person->organization_id, $person->name, $person->is_organization_admin, $person->activated_at])
        ->toBe([$organization->id, 'Nico Ejemplo', false, null])
        ->and(areaNames($person))->toBe([]);
    $link = shownLink($response);
    // Para quien no administra, el mensaje no dice que vaya a administrar.
    $response->assertSee('Tienes una cuenta en HoldBy, en «Tienda Norte».')->assertDontSee('para administrar');
    $this->get('/personas')->assertSee('Nico Ejemplo')->assertSee('Sin área')->assertDontSee(secretOf($link));
});

test('RF-01: las áreas de una persona se pueden cambiar', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization);
    $legal = area($organization, 'Legal', $person);
    $design = area($organization, 'Diseño', $person);
    $product = area($organization, 'Producto');
    $url = "/personas/{$person->id}/areas";
    $seen = [(string) $legal->id, (string) $design->id];

    $this->actingAs($admin)->post($url, ['areas' => [(string) $legal->id, (string) $product->id], 'current_areas' => $seen])
        ->assertRedirect("/personas/{$person->id}");

    expect(areaNames($person))->toBe(['Legal', 'Producto']);
    $before = everythingAdministered();
    // Otra persona las cambió con la página abierta: no se pisa.
    $this->post($url, ['areas' => [(string) $design->id], 'current_areas' => $seen])->assertConflict();
    expect(everythingAdministered())->toBe($before);
    // Sin marcar ninguna, el navegador no envía el campo.
    $this->post($url, ['current_areas' => [(string) $legal->id, (string) $product->id]])->assertRedirect("/personas/{$person->id}");
    expect(areaNames($person))->toBe([]);
});

test('CA-56: un correo solo puede tener una cuenta', function (bool $sameOrganization) {
    [$organization, $admin] = orgAdmin('Tienda Norte');
    [$other] = orgAdmin('Tienda Sur');
    member($sameOrganization ? $organization : $other, ['email' => 'nico@tienda.example']);
    $this->actingAs($admin);
    $before = everythingAdministered();

    $this->post('/personas', newPerson(['email' => 'NICO@Tienda.example']))->assertRedirect('/personas');

    $this->get('/personas')->assertSee('id="email-error">Ya hay una cuenta con ese correo.', false)->assertDontSee('Tienda Sur');
    expect(everythingAdministered())->toBe($before);
})->with(['en esta organización' => [true], 'en otra' => [false]]);

test('RF-01: tampoco se repite el correo de quien administra HoldBy', function () {
    holdByAdmin();
    [, $admin] = orgAdmin();
    $this->actingAs($admin);
    $before = everythingAdministered();

    $this->post('/personas', newPerson(['email' => 'ada@holdby.example']))
        ->assertSessionHasErrors(['email' => 'Ya hay una cuenta con ese correo.'], null, 'create');

    expect(everythingAdministered())->toBe($before);
});

test('RF-01: un correo no se corrige hacia uno que ya existe', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization, ['email' => 'nico@tienda.example'], activated: false);
    member($organization, ['email' => 'leo@tienda.example']);
    linkFor($person, $admin);
    $this->actingAs($admin);
    $before = everythingAdministered();

    $this->post("/personas/{$person->id}/datos", editOf($person, ['email' => 'LEO@Tienda.example']))
        ->assertSessionHasErrors(['email' => 'Ya hay una cuenta con ese correo.'], null, 'details');

    expect(everythingAdministered())->toBe($before);
});

test('RF-01: el correo se corrige mientras la cuenta no esté activada', function () {
    [$organization, $admin] = orgAdmin();
    $never = member($organization, ['email' => 'nioc@tienda.example'], activated: false);
    // La activó, la desactivaron y la volvieron a activar.
    $again = member($organization, ['email' => 'leo@tienda.example']);
    $again->forceFill(['activated_at' => null])->save();
    $old = linkFor($never, $admin);
    $kept = linkFor($again, $admin);
    $this->actingAs($admin);

    $this->post("/personas/{$never->id}/datos", editOf($never, ['email' => 'nico@tienda.example']))->assertSessionHasNoErrors();
    expect($never->fresh()->email)->toBe('nico@tienda.example');
    $before = everythingAdministered();

    $this->post("/personas/{$again->id}/datos", editOf($again, ['email' => 'otra@tienda.example']))
        ->assertSessionHasErrors(['email' => 'Esta cuenta ya se ha activado: su correo no se puede cambiar.'], null, 'details');

    expect(everythingAdministered())->toBe($before);
    auth()->logout();
    openLink($this, $old)->assertNotFound();
    openLink($this, $kept)->assertOk();
});

test('RF-01: guardar el mismo correo no cambia el enlace ni apunta nada', function (string $email, string $name) {
    [$organization, $admin] = orgAdmin();
    $person = member($organization, ['name' => 'Nioc', 'email' => 'nico@tienda.example'], activated: false);
    $link = linkFor($person, $admin);
    $events = LinkEvent::query()->count();

    $this->actingAs($admin)->post("/personas/{$person->id}/datos", editOf($person, ['name' => $name, 'email' => $email]))
        ->assertRedirect("/personas/{$person->id}");

    expect([$person->fresh()->name, $person->fresh()->email])->toBe([$name, 'nico@tienda.example'])
        ->and(LinkEvent::query()->count())->toBe($events);
    auth()->logout();
    openLink($this, $link)->assertOk();
})->with(['nico@tienda.example', 'NICO@Tienda.example'])->with(['Nioc', 'Nico']);

test('RF-01: al corregir el correo se da un enlace nuevo y queda apuntado', function () {
    $this->freezeSecond();
    [$organization, $admin] = orgAdmin();
    $person = member($organization, ['email' => 'nioc@tienda.example'], activated: false);
    $old = linkFor($person, $admin);

    $response = $this->actingAs($admin)
        ->post("/personas/{$person->id}/datos", editOf($person, ['email' => 'nico@tienda.example']))
        ->assertOk()->assertSee('nico@tienda.example');
    $new = shownLink($response);

    expect(ActivationLink::query()->sole()->expires_at->equalTo(now()->addDays(7)))->toBeTrue()
        ->and(LinkEvent::query()->orderBy('id')->get()->map(fn (LinkEvent $event) => [$event->type, $event->actor_id])->all())->toBe([
            [LinkEventType::Given, $admin->id],
            [LinkEventType::EmailCorrected, $admin->id],
            [LinkEventType::Given, $admin->id],
        ]);
    auth()->logout();
    openLink($this, $old)->assertNotFound();
    openLink($this, $new)->assertOk();
});

test('RF-01: dos cambios a la vez sobre los datos de una persona no se pisan', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization, ['name' => 'Nioc']);
    $form = editOf($person, ['name' => 'Nico']);
    $this->actingAs($admin)->post("/personas/{$person->id}/datos", $form)->assertRedirect("/personas/{$person->id}");
    $before = everythingAdministered();

    $this->post("/personas/{$person->id}/datos", [...$form, 'name' => 'Nicolás'])->assertConflict();

    expect(everythingAdministered())->toBe($before);
});

test('CA-57: solo administra quien es administrador', function (string $method, string $uri) {
    [$organization] = orgAdmin();
    $area = area($organization, 'Legal');
    $person = member($organization, ['name' => 'Leo']);
    $target = member($organization, ['name' => 'Vera Oculta', 'email' => 'oculta@tienda.example'], activated: false);
    $this->actingAs($person);
    $before = everythingAdministered();
    $uri = strtr($uri, ['{area}' => $area->id, '{person}' => $target->id]);

    $this->call($method, $uri, ['name' => 'Otro', 'email' => 'x@tienda.example', 'new_name' => 'Otro', 'admin' => '1'])
        ->assertForbidden()->assertDontSee('oculta@tienda.example');

    expect(everythingAdministered())->toBe($before);
})->with([
    ['GET', '/areas'], ['POST', '/areas'], ['POST', '/areas/{area}'], ['GET', '/personas'], ['POST', '/personas'],
    ['GET', '/personas/{person}'], ['POST', '/personas/{person}/datos'], ['POST', '/personas/{person}/areas'],
    ['POST', '/personas/{person}/administracion'], ['POST', '/personas/{person}/enlace'],
    ['POST', '/personas/{person}/desactivar'], ['POST', '/personas/{person}/activar'], ['GET', '/organizaciones'],
    ['POST', '/organizaciones'],
]);

test('CA-57: el menú de administrar solo lo ve quien administra', function () {
    [$organization, $admin] = orgAdmin();
    $links = ['href="'.route('areas').'"', 'href="'.route('people').'"'];

    $this->actingAs($admin)->get('/proyectos')->assertOk()->assertSeeInOrder($links, false);

    $page = asPerson($this, member($organization))->get('/proyectos')->assertOk();

    foreach ($links as $link) {
        $page->assertDontSee($link, false);
    }
});

test('CA-52: quien administra HoldBy no gestiona lo de dentro', function (string $method, string $uri) {
    [$organization, $person] = orgAdmin();
    $area = area($organization, 'Legal', $person);
    $this->actingAs(holdByAdmin());
    $before = everythingAdministered();
    $uri = strtr($uri, ['{area}' => $area->id, '{person}' => $person->id]);

    $this->call($method, $uri, ['name' => 'Otro', 'email' => 'x@tienda.example', 'new_name' => 'Otro', 'admin' => '0'])
        ->assertForbidden()->assertDontSee('Legal')->assertDontSee($person->email);

    expect(everythingAdministered())->toBe($before);
})->with([
    ['GET', '/areas'], ['POST', '/areas'], ['POST', '/areas/{area}'], ['GET', '/personas'], ['POST', '/personas'],
    ['GET', '/personas/{person}'], ['POST', '/personas/{person}/datos'], ['POST', '/personas/{person}/areas'],
    ['POST', '/personas/{person}/administracion'], ['POST', '/personas/{person}/enlace'],
    ['POST', '/personas/{person}/desactivar'], ['POST', '/personas/{person}/activar'], ['GET', '/proyectos'],
]);

test('CA-58: un administrador solo gestiona su organización', function (string $method, string $uri, array $data) {
    [$north, $admin] = orgAdmin('Tienda Norte');
    $own = member($north);
    $ownArea = area($north, 'Diseño');
    [$south, $southAdmin] = orgAdmin('Tienda Sur', ['name' => 'Persona Ajena']);
    $area = area($south, 'Área Ajena');
    $this->actingAs($admin);
    $before = everythingAdministered();
    $ids = ['{area}' => $area->id, '{person}' => $southAdmin->id, '{own}' => $own->id, '{ownArea}' => $ownArea->id];
    $data = array_map(fn (mixed $value) => is_array($value) ? array_map(fn (string $id) => strtr($id, $ids), $value) : $value, $data);

    $this->call($method, strtr($uri, $ids), $data)->assertNotFound()->assertDontSee('Persona Ajena')->assertDontSee('Área Ajena');

    expect(everythingAdministered())->toBe($before);
})->with([
    'abrir su persona' => ['GET', '/personas/{person}', []],
    'cambiar su nombre' => ['POST', '/personas/{person}/datos', ['name' => 'Otro', 'email' => 'x@tienda.example']],
    'sus áreas' => ['POST', '/personas/{person}/areas', []],
    'nombrarla' => ['POST', '/personas/{person}/administracion', ['admin' => '0']],
    'su enlace' => ['POST', '/personas/{person}/enlace', []],
    'desactivarla' => ['POST', '/personas/{person}/desactivar', []],
    'activarla' => ['POST', '/personas/{person}/activar', []],
    'cambiar su área' => ['POST', '/areas/{area}', ['new_name' => 'Otra', 'current_name' => 'Área Ajena']],
    'una persona propia en su área' => ['POST', '/personas/{own}/areas', ['areas' => ['{ownArea}', '{area}']]],
    'crear en su área' => ['POST', '/personas', ['name' => 'Nico', 'email' => 'nico@tienda.example', 'areas' => ['{area}']]],
    'un número imposible' => ['GET', '/personas/99999999999999999999', []],
    'un área imposible' => ['POST', '/personas/{own}/areas', ['areas' => ['99999999999999999']]],
]);

test('RF-04: se sabe quién dio el último enlace', function () {
    $this->travelTo('2026-03-02 09:30:00 UTC');
    [$organization, $first] = orgAdmin(admin: ['name' => 'Vera Ejemplo']);
    $second = member($organization, ['name' => 'Leo Ejemplo'], admin: true);
    $person = member($organization, activated: false);
    linkFor($person, $second);

    $link = shownLink($this->actingAs($first)->post("/personas/{$person->id}/enlace")->assertOk());

    $expected = 'Último enlace: lo dio Vera Ejemplo el 2 de marzo de 2026 a las 10:30';
    asPerson($this, $second)->get("/personas/{$person->id}")->assertSee($expected)->assertDontSee(secretOf($link));
    $this->get('/personas')->assertSee($expected)->assertDontSee(secretOf($link));
});

test('RF-04: se ve quién está sin activar y desde cuándo', function () {
    $this->travelTo('2026-03-02 09:00:00 UTC');
    [$organization, $admin] = orgAdmin();
    $returned = member($organization, ['name' => 'Leo Vuelve']);
    $active = member($organization, ['name' => 'Vera Activa']);
    $this->travelTo('2026-03-05 09:00:00 UTC');
    $this->actingAs($admin)->post('/personas', newPerson(['name' => 'Nico Nuevo']))->assertOk();
    $this->travelTo('2026-03-09 09:00:00 UTC');
    $this->post("/personas/{$returned->id}/desactivar")->assertRedirect("/personas/{$returned->id}");
    $this->travelTo('2026-03-12 09:00:00 UTC');
    $this->post("/personas/{$returned->id}/activar")->assertOk();

    $page = $this->get('/personas')->assertOk()->getContent();

    $row = fn (Person $person): string => preg_match('#<li[^>]*data-person="'.$person->id.'".*?</li>#s', $page, $found) === 1 ? $found[0] : '';
    expect($row(Person::findByEmail('nico@tienda.example')))->toContain('Sin activar desde el 5 de marzo de 2026')
        ->and($row($returned))->toContain('Sin activar desde el 12 de marzo de 2026')
        ->and($row($active))->not->toContain('Sin activar')->toContain('Vera Activa');
});

test('RF-04: dar y usar enlaces deja un rastro que no se pierde', function () {
    [$organization, $first] = orgAdmin(admin: ['name' => 'Vera Ejemplo']);
    $second = member($organization, ['name' => 'Leo Ejemplo'], admin: true);
    $ada = holdByAdmin();
    $this->travelTo('2026-03-02 09:00:00 UTC');
    $given = shownLink($this->actingAs($ada)->post("/organizaciones/{$organization->id}/administradores/{$second->id}/enlace"));
    auth()->logout();
    $this->travelTo('2026-03-03 09:00:00 UTC');
    choosePassword($this, $given, ['password' => 'una frase bien larga', 'password_confirmation' => 'una frase bien larga'])->assertRedirect('/proyectos');
    auth()->logout();
    $this->travelTo('2026-03-04 09:00:00 UTC');
    $last = shownLink(asPerson($this, $first)->post("/personas/{$second->id}/enlace")->assertOk());

    $this->get("/personas/{$second->id}")->assertSeeInOrder([
        'Ada Ejemplo (administra HoldBy) dio un enlace', '2 de marzo de 2026',
        'Leo Ejemplo usó su enlace', '3 de marzo de 2026',
        'Vera Ejemplo dio un enlace', '4 de marzo de 2026',
    ])->assertDontSee(secretOf($given))->assertDontSee(secretOf($last));
});

test('RF-04: el registro enseña también los anulados', function () {
    [$organization, $admin] = orgAdmin(admin: ['name' => 'Vera Ejemplo']);
    $person = member($organization, activated: false);
    DB::transaction(fn () => app(ActivationLinks::class)->record($person, holdByAdmin(), LinkEventType::Revoked));

    $this->actingAs($admin)->get("/personas/{$person->id}")->assertSee('Se anuló un enlace que dio Ada Ejemplo (administra HoldBy)');
});

test('CA-65: quien administra HoldBy regenera el enlace de un administrador, y los de su organización ven quién y cuándo', function () {
    $this->travelTo('2026-03-02 09:30:00 UTC');
    [$organization, $admin] = orgAdmin();
    $other = member($organization, admin: true);
    $this->actingAs(holdByAdmin())->post("/organizaciones/{$organization->id}/administradores/{$other->id}/enlace")->assertOk();

    asPerson($this, $admin)->get("/personas/{$other->id}")
        ->assertSee('Último enlace: lo dio Ada Ejemplo (administra HoldBy) el 2 de marzo de 2026 a las 10:30');
});

test('RF-04: un administrador regenera el enlace de una persona de su organización', function (bool $activated, int $hours) {
    $this->freezeSecond();
    [$organization, $admin] = orgAdmin();
    $person = member($organization, activated: $activated);
    $old = linkFor($person, $admin);

    $new = shownLink($this->actingAs($admin)->post("/personas/{$person->id}/enlace")->assertOk());

    $link = ActivationLink::query()->where('person_id', $person->id)->sole();
    expect($link->expires_at->equalTo(now()->addHours($hours)))->toBeTrue()
        ->and([$link->given_by_id, LinkEvent::query()->latest('id')->first()->type])->toBe([$admin->id, LinkEventType::Given]);
    auth()->logout();
    openLink($this, $old)->assertNotFound();
    openLink($this, $new)->assertOk();
})->with(['sin activar' => [false, 168], 'ya activada' => [true, 48]]);

test('RF-01: un nombre de persona de más de 100 caracteres se rechaza', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization);
    $this->actingAs($admin);
    $before = everythingAdministered();
    $long = str_repeat('a', 101);

    $this->post('/personas', newPerson(['name' => $long]))->assertSessionHasErrors(['name' => 'Es demasiado largo.'], null, 'create');
    $this->post("/personas/{$person->id}/datos", editOf($person, ['name' => $long]))
        ->assertSessionHasErrors(['name' => 'Es demasiado largo.'], null, 'details');

    expect(everythingAdministered())->toBe($before);
});

test('RF-01: lo que no es una lista de áreas da un error de validación', function (mixed $areas) {
    [$organization, $admin] = orgAdmin();
    $person = member($organization);
    $this->actingAs($admin);
    $before = everythingAdministered();

    $this->post("/personas/{$person->id}/areas", ['areas' => $areas])->assertRedirect("/personas/{$person->id}")->assertSessionHasErrors(['areas'], null, 'areas');
    $this->post('/personas', newPerson(['areas' => $areas]))->assertSessionHasErrors(['areas'], null, 'create');

    expect(everythingAdministered())->toBe($before);
})->with(['un texto' => 'Legal', 'un nombre' => [['Legal']], 'listas dentro' => [[['1']]]]);

test('RF-01: la persona, sus áreas y su enlace se crean a la vez o no se crean', function () {
    [$organization, $admin] = orgAdmin();
    $legal = area($organization, 'Legal');
    $this->actingAs($admin);
    $before = everythingAdministered();
    LinkEvent::creating(fn () => throw new RuntimeException('Falla al apuntar el enlace.'));

    $this->post('/personas', newPerson(['areas' => [(string) $legal->id]]))->assertServerError();

    expect(everythingAdministered())->toBe($before);
});

test('RF-01: tras un error en los datos de una persona se sigue comparando con lo que se veía', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization, ['email' => 'nico@tienda.example'], activated: false);
    $this->actingAs($admin)->post("/personas/{$person->id}/datos", [
        'current_name' => 'Nico Ejemplo', 'current_email' => 'nico@tienda.example', 'name' => 'Nico Ejemplo', 'email' => 'mal',
    ]);
    $person->update(['name' => 'Nico Cambiado', 'email' => 'otro@tienda.example']);

    $this->get("/personas/{$person->id}")
        ->assertSee('name="current_name" value="Nico Ejemplo"', false)
        ->assertSee('name="current_email" value="nico@tienda.example"', false);
});
