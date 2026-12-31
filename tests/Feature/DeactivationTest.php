<?php

use App\Domain\Access\LinkEventType;
use App\Infrastructure\Access\ActivationLink;
use App\Infrastructure\Access\LinkEvent;
use App\Infrastructure\Access\Person;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require_once __DIR__.'/../SignsIn.php';

const LAST_ADMIN = 'Es la única persona que administra con la cuenta activada. Antes nombra a otra y espera a que active la suya.';

test('CA-142: quien se desactiva deja de entrar al momento', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization, ['email' => 'leo@norte.example']);
    $link = linkFor($person, $admin);
    $one = device($this);
    $two = device($this);
    $boss = device($this);
    foreach ([$one, $two] as $equipment) {
        $equipment('POST', '/entrar/password', credentials())->assertRedirect('/proyectos');
        $equipment('GET', '/proyectos')->assertOk();
    }
    $boss('POST', '/entrar/password', ['email' => $admin->email, 'password' => 'contraseña-de-prueba']);
    // Se pide confirmación antes de desactivar.
    $boss('GET', "/personas/{$person->id}")->assertSee('Sí, desactivar la cuenta');

    $boss('POST', "/personas/{$person->id}/desactivar")->assertRedirect("/personas/{$person->id}");

    foreach ([$one, $two] as $equipment) {
        $equipment('GET', '/proyectos')->assertRedirect('/entrar');
    }
    $one('POST', '/entrar/password', credentials())->assertRedirect('/entrar');
    $one('GET', '/entrar')->assertSee('No hemos podido entrar. Revisa el correo y la contraseña.');
    $one('GET', '/proyectos')->assertRedirect('/entrar');
    $two('POST', '/activar/enlace', ['link' => $link])->assertNotFound();
    $boss('GET', '/personas')->assertOk();
});

test('CA-142: quien se desactiva a sí misma sale de la app', function () {
    [$organization, $admin] = orgAdmin();
    member($organization, admin: true);
    $browser = device($this);
    $browser('POST', '/entrar/password', ['email' => $admin->email, 'password' => 'contraseña-de-prueba']);

    $browser('POST', "/personas/{$admin->id}/desactivar")->assertRedirect("/personas/{$admin->id}");

    $browser('GET', "/personas/{$admin->id}")->assertRedirect('/entrar');
});

test('RF-46: al desactivarla pierde sus áreas y la administración', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization, ['name' => 'Leo Ejemplo'], admin: true);
    area($organization, 'Legal', $person);
    area($organization, 'Diseño', $person, $admin);

    $this->actingAs($admin)->post("/personas/{$person->id}/desactivar")->assertRedirect("/personas/{$person->id}");

    expect(areaNames($person))->toBe([])
        ->and($person->fresh()->is_organization_admin)->toBeFalse()
        ->and($person->fresh()->name)->toBe('Leo Ejemplo')
        ->and(areaNames($admin))->toBe(['Diseño']);
    $page = $this->get('/personas')->assertOk()->getContent();
    preg_match('#<li[^>]*data-person="'.$person->id.'".*?</li>#s', $page, $row);
    expect($row[0])->toContain('Leo Ejemplo')->toContain('Desactivada')->not->toContain('Sin activar');
});

test('CA-143: volver a activarla da un enlace nuevo', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization, ['email' => 'leo@norte.example']);
    area($organization, 'Legal', $person);
    $this->actingAs($admin)->post("/personas/{$person->id}/desactivar");
    $before = everythingAdministered();
    // Sin volver a activarla, no se le da ningún enlace ni vuelve a tener áreas o la administración.
    $this->post("/personas/{$person->id}/enlace")->assertRedirect("/personas/{$person->id}")
        ->assertSessionHasErrors(['account' => 'Esta cuenta está desactivada. Vuelve a activarla antes.'], null, 'account');
    $this->post("/personas/{$person->id}/administracion", ['admin' => '1'])->assertSessionHasErrors(['account'], null, 'account');
    $this->post("/personas/{$person->id}/areas", [])->assertSessionHasErrors(['account'], null, 'account');
    expect(everythingAdministered())->toBe($before);

    $response = $this->post("/personas/{$person->id}/activar")->assertOk();
    $link = shownLink($response);

    $fresh = $person->fresh();
    expect([$fresh->activated_at, $fresh->deactivated_at, $fresh->password])->toBe([null, null, null])
        ->and($fresh->first_activated_at)->not->toBeNull()
        ->and(areaNames($person))->toBe([]);
    $this->get('/personas')->assertSee('Sin activar desde');
    auth()->logout();
    signIn($this)->assertRedirect('/entrar');
    $this->assertGuest();
    choosePassword($this, $link, ['password' => 'otra frase bien larga', 'password_confirmation' => 'otra frase bien larga'])->assertRedirect('/proyectos');
    expect(Hash::check('otra frase bien larga', $person->fresh()->password))->toBeTrue()
        ->and($person->fresh()->activated_at)->not->toBeNull();
});

// Si no, la sesión de antes de desactivarla volvería a valer con la cuenta activada otra vez.
test('CA-143: una sesión anterior a desactivarla no vuelve a valer al activarla', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization, ['email' => 'leo@norte.example']);
    $old = device($this);
    $old('POST', '/entrar/password', credentials())->assertRedirect('/proyectos');
    $boss = device($this);
    $boss('POST', '/entrar/password', ['email' => $admin->email, 'password' => 'contraseña-de-prueba']);
    $boss('POST', "/personas/{$person->id}/desactivar");
    $link = shownLink($boss('POST', "/personas/{$person->id}/activar"));
    $new = device($this);
    $new('POST', '/activar/contrasena', ['link' => $link, 'password' => 'otra frase bien larga', 'password_confirmation' => 'otra frase bien larga'])->assertRedirect('/proyectos');

    $old('GET', '/proyectos')->assertRedirect('/entrar');
});

test('RF-46: no se desactiva al último administrador', function () {
    [$organization, $admin] = orgAdmin();
    member($organization, admin: true, activated: false);
    area($organization, 'Legal', $admin);
    $this->actingAs($admin);
    $before = everythingAdministered();

    $this->post("/personas/{$admin->id}/desactivar")
        ->assertRedirect("/personas/{$admin->id}");

    $this->get("/personas/{$admin->id}")->assertSee(LAST_ADMIN);
    expect(everythingAdministered())->toBe($before);
});

test('RF-46: dejar de administrar y desactivar a la vez no deja sin administrador', function (string $first) {
    [$organization, $one] = orgAdmin();
    $two = member($organization, admin: true);
    $this->actingAs($one);
    if ($first === 'quitar') {
        // La otra ya le ha quitado la administración: su desactivación llega tarde.
        DB::table('people')->where('id', $one->id)->update(['is_organization_admin' => false]);
        $action = fn () => $this->post("/personas/{$two->id}/desactivar");
    } else {
        DB::table('people')->where('id', $one->id)->update([
            'is_organization_admin' => false, 'activated_at' => null, 'password' => null, 'deactivated_at' => now(),
        ]);
        $action = fn () => $this->post("/personas/{$two->id}/administracion", ['admin' => '0']);
    }
    $before = everythingAdministered();

    $action()->assertForbidden();

    expect(everythingAdministered())->toBe($before)
        ->and($organization->administrators()->whereNotNull('activated_at')->pluck('id')->all())->toBe([$two->id]);
})->with(['quitar', 'desactivar']);

test('RF-46: solo la desactiva quien administra su organización', function () {
    [$organization] = orgAdmin('Tienda Norte');
    $person = member($organization);
    $plain = member($organization);
    [, $other] = orgAdmin('Tienda Sur');
    $ada = holdByAdmin();
    $before = everythingAdministered();
    $url = "/personas/{$person->id}/desactivar";

    $this->actingAs($plain)->post($url)->assertForbidden();
    asPerson($this, $ada)->post($url)->assertForbidden();
    asPerson($this, $other)->post($url)->assertNotFound();

    expect(everythingAdministered())->toBe($before);
});

test('RF-46: la base de datos no admite una cuenta desactivada que entre o administre', function (array $state) {
    [$organization] = orgAdmin();
    $person = member($organization);

    DB::table('people')->where('id', $person->id)->update([
        'deactivated_at' => now(), 'activated_at' => null, 'password' => null, ...$state,
    ]);
})->with([
    'activada' => [['activated_at' => '2026-01-15 10:00:00+00']],
    'con contraseña' => [['password' => 'una-huella']],
    'administrando' => [['is_organization_admin' => true]],
])->throws(QueryException::class, 'people_deactivated_check');

test('RF-46: desactivar dos veces no cambia nada', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization);
    $this->actingAs($admin)->post("/personas/{$person->id}/desactivar");
    $before = everythingAdministered();

    $this->travel(1)->days();
    $this->post("/personas/{$person->id}/desactivar")->assertRedirect("/personas/{$person->id}");

    expect(everythingAdministered())->toBe($before);
});

test('RF-46: volver a activar una cuenta que no está desactivada no cambia nada', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization);
    $this->actingAs($admin);
    $before = everythingAdministered();

    $this->post("/personas/{$person->id}/activar")->assertConflict()->assertSee('Otra persona lo ha cambiado mientras lo hacías');

    expect(everythingAdministered())->toBe($before)
        ->and(ActivationLink::query()->count())->toBe(0)
        ->and(Person::query()->find($person->id)->password)->toBe($person->password);
});

test('RF-46: con la cuenta desactivada solo se puede volver a activar', function (string $action, array $data) {
    [$organization, $admin] = orgAdmin();
    $person = member($organization, ['name' => 'Nico', 'email' => 'nico@tienda.example'], activated: false);
    area($organization, 'Legal');
    $this->actingAs($admin)->post("/personas/{$person->id}/desactivar");
    $before = everythingAdministered();

    $this->post("/personas/{$person->id}/{$action}", $data)->assertRedirect("/personas/{$person->id}");
    $this->get("/personas/{$person->id}")->assertSee('Esta cuenta está desactivada. Vuelve a activarla antes.')
        ->assertDontSee('action="'.url("/personas/{$person->id}/datos").'"', false);

    expect(everythingAdministered())->toBe($before);
})->with([
    'el nombre' => ['datos', ['name' => 'Otro', 'email' => 'nico@tienda.example', 'current_name' => 'Nico', 'current_email' => 'nico@tienda.example']],
    'el correo' => ['datos', ['name' => 'Nico', 'email' => 'otro@tienda.example', 'current_name' => 'Nico', 'current_email' => 'nico@tienda.example']],
    'las áreas' => ['areas', []],
    'administrar' => ['administracion', ['admin' => '1']],
    'el enlace' => ['enlace', []],
]);

test('RF-46: cada enlace anulado al desactivar la cuenta queda apuntado', function () {
    $this->travelTo('2026-01-15 10:00:00');
    [$organization, $admin] = orgAdmin();
    $other = member($organization, admin: true);
    linkFor($other, $admin);
    $newcomer = member($organization, activated: false);
    $active = member($organization);
    linkFor($newcomer, $other);
    linkFor($active, $other);

    $this->actingAs($admin)->post("/personas/{$other->id}/desactivar")->assertRedirect("/personas/{$other->id}");

    $events = LinkEvent::query()->where('type', LinkEventType::Revoked)->orderBy('person_id')->get();
    expect($events->map(fn (LinkEvent $event) => [$event->organization_id, $event->person_id, $event->actor_id])->all())->toBe([
        [$organization->id, $other->id, $admin->id],
        [$organization->id, $newcomer->id, $other->id],
        [$organization->id, $active->id, $other->id],
    ])->and($events->every(fn (LinkEvent $event) => $event->occurred_at->equalTo(now())))->toBeTrue();
    $page = $this->get('/personas')->assertOk()->getContent();
    preg_match_all('#<li[^>]*data-person="(\d+)".*?</li>#s', $page, $found);
    $rows = array_combine(array_map(intval(...), $found[1]), $found[0]);
    expect($rows[$newcomer->id])->toContain('Enlace anulado')
        ->and($rows[$active->id])->toContain('Enlace anulado')
        ->and($rows[$other->id])->toContain('Desactivada')->not->toContain('Enlace anulado');
    $this->get("/personas/{$other->id}")->assertSee("Se anuló un enlace que dio {$admin->name}")->assertDontSee('Enlace anulado');
});

test('RF-46: si la anulación no se puede apuntar, la cuenta no se desactiva', function () {
    [$organization, $admin] = orgAdmin();
    $person = member($organization);
    $link = linkFor($person, $admin);
    area($organization, 'Legal', $person);
    $this->actingAs($admin);
    $before = everythingAdministered();
    LinkEvent::creating(function (LinkEvent $event): void {
        if ($event->type === LinkEventType::Revoked) {
            throw new RuntimeException('Falla al apuntar la anulación.');
        }
    });

    $this->post("/personas/{$person->id}/desactivar")->assertServerError();

    expect(everythingAdministered())->toBe($before);
    auth()->logout();
    openLink($this, $link)->assertOk();
});
