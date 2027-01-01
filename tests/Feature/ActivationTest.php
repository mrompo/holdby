<?php

use App\Domain\Access\LinkEventType;
use App\Infrastructure\Access\ActivationLink;
use App\Infrastructure\Access\LinkEvent;
use App\Infrastructure\Access\Person;
use Illuminate\Database\QueryException;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

require_once __DIR__.'/../SignsIn.php';

const NEW_PASSWORD = 'una frase bien larga';

const DEAD_LINK = 'Este enlace ya no vale. Pide otro a quien administra tu organización o, si eres tú, a quien te lo envió.';

/** @return array<string, string> */
function newPassword(string $password = NEW_PASSWORD, ?string $repeated = null): array
{
    return ['password' => $password, 'password_confirmation' => $repeated ?? $password];
}

function newcomer(array $attributes = []): Person
{
    return organizationWithAdmin(admin: $attributes)[1];
}

/**
 * La cuenta, su enlace y su registro, tal como están guardados.
 *
 * @return array<int, array<int, object>>
 */
function accountState(Person $person): array
{
    return [
        DB::table('people')->where('id', $person->id)->get()->all(),
        DB::table('activation_links')->where('person_id', $person->id)->get()->all(),
        DB::table('link_events')->where('person_id', $person->id)->orderBy('id')->get()->all(),
    ];
}

/** @param array<int, array<int, object>> $before La foto de antes de la petición que se ha rechazado. */
function assertStillInactive(Person $person, array $before): void
{
    expect($person->fresh()->activated_at)->toBeNull()
        ->and(ActivationLink::query()->where('person_id', $person->id)->exists())->toBeTrue()
        ->and(accountState($person))->toEqual($before);
}

test('CA-59: con el enlace se elige contraseña y se entra', function () {
    $person = newcomer(['password' => null]);
    $link = linkFor($person);

    openLink($this, $link)->assertOk()->assertSee('<title>Activar tu cuenta · HoldBy</title>', false);
    choosePassword($this, $link, newPassword('doce letras!'))->assertRedirect('/proyectos');

    $this->assertAuthenticatedAs($person->fresh());
    auth()->logout();
    signIn($this, ['email' => $person->email, 'password' => 'doce letras!'])->assertRedirect('/proyectos');
    expect($person->fresh()->activated_at)->not->toBeNull()
        ->and($person->fresh()->first_activated_at)->not->toBeNull();
});

test('RF-04: el primer enlace vale siete días y el de recuperación, 48 horas', function () {
    $this->freezeSecond();
    $first = newcomer();
    [, $recovering] = organizationWithAdmin('Tienda Sur', activated: true);
    $firstLink = linkFor($first);
    $recoveryLink = linkFor($recovering);

    $this->travel(48 * 3600 - 1)->seconds();
    openLink($this, $recoveryLink)->assertOk();
    $this->travel(1)->seconds();
    openLink($this, $recoveryLink)->assertNotFound()->assertSee(DEAD_LINK);
    choosePassword($this, $recoveryLink, newPassword())->assertNotFound();
    openLink($this, $firstLink)->assertOk();

    $this->travel(5 * 24 * 3600 - 1)->seconds();
    openLink($this, $firstLink)->assertOk();
    $this->travel(1)->seconds();
    openLink($this, $firstLink)->assertNotFound()->assertSee(DEAD_LINK);
    choosePassword($this, $firstLink, newPassword())->assertNotFound();
    expect($first->fresh()->activated_at)->toBeNull();
});

test('RF-04: el enlace se da con un mensaje listo para copiar', function () {
    $this->travelTo('2026-12-29 10:00:00');
    $admin = holdByAdmin();

    $created = $this->actingAs($admin)->post('/organizaciones', [
        'organization_name' => 'Tienda Norte', 'admin_name' => 'Vera Ejemplo', 'admin_email' => 'vera@tienda.example',
    ]);
    $link = shownLink($created);

    $created->assertOk()
        ->assertSee('Hola, Vera Ejemplo.')
        ->assertSee('para que elijas tu contraseña')
        ->assertSee(config('app.url').$link)
        ->assertSee('Vale hasta el 5 de enero de 2027 a las 11:00 (hora de Madrid)')
        ->assertSee('Copiar mensaje')
        ->assertSee('Copiar enlace');

    $person = Person::findByEmail('vera@tienda.example');
    $regenerated = $this->post("/organizaciones/{$person->organization_id}/administradores/{$person->id}/enlace");

    $regenerated->assertOk()->assertSee('Hola, Vera Ejemplo.')->assertSee(config('app.url').shownLink($regenerated));
});

test('RF-04: una contraseña corta o mal repetida se rechaza', function (array $data, string $field, string $message) {
    $person = newcomer();
    $link = linkFor($person);

    $before = accountState($person);
    choosePassword($this, $link, $data)->assertUnprocessable()->assertSee('id="'.$field.'-error">'.$message, false);

    $this->assertGuest();
    assertStillInactive($person, $before);
})->with([
    'de 11 caracteres' => [newPassword('once letras'), 'password', 'Usa 12 caracteres como mínimo, sin contar los espacios de los extremos.'],
    'repetida distinta' => [newPassword(NEW_PASSWORD, 'otra frase bien larga'), 'password_confirmation', 'Las dos contraseñas no coinciden.'],
    'sin escribir' => [['password' => '', 'password_confirmation' => ''], 'password', 'Escribe una contraseña.'],
    'una lista en lugar de un texto' => [['password' => ['x'], 'password_confirmation' => ['x']], 'password', 'Escribe una contraseña.'],
]);

test('RF-04: una contraseña fácil de adivinar se rechaza', function (string $password, string $message) {
    $person = newcomer(['name' => 'Vera Ejemplo', 'email' => 'vera@tienda.example']);
    $link = linkFor($person);

    $before = accountState($person);
    choosePassword($this, $link, newPassword($password))->assertUnprocessable()->assertSee('id="password-error">'.$message, false);
    assertStillInactive($person, $before);
})->with([
    'común' => ['PasswordPassword', 'Es una de las contraseñas más usadas y se adivina enseguida. Elige otra.'],
    'su nombre' => ['VERA ejemplo', 'No uses tu nombre como contraseña: se adivina enseguida.'],
    'su correo' => ['Vera@Tienda.Example', 'No uses tu correo como contraseña: se adivina enseguida.'],
]);

test('RF-04: una contraseña de más de 72 bytes se rechaza', function (string $password, string $limit) {
    $person = newcomer();
    $link = linkFor($person);
    $message = 'La contraseña es demasiado larga: como mucho 72 caracteres, y menos si lleva acentos o emojis.';

    $before = accountState($person);
    choosePassword($this, $link, newPassword($password))->assertUnprocessable()->assertSee('id="password-error">'.$message, false);
    assertStillInactive($person, $before);

    choosePassword($this, $link, newPassword($limit))->assertRedirect('/proyectos');
    expect(Hash::check($limit, $person->fresh()->password))->toBeTrue();
})->with([
    'sin acentos' => [str_repeat('a b ', 18).'c', str_repeat('a b ', 18)],
    'con acentos en el límite' => [str_repeat('á', 36).'a', str_repeat('á', 36)],
]);

test('CA-66: con otra cuenta abierta hay que salir antes', function () {
    $person = newcomer(['name' => 'Vera Ejemplo', 'email' => 'vera@tienda.example']);
    $link = linkFor($person);
    [, $other] = organizationWithAdmin('Tienda Sur', activated: true);

    $before = accountState($person);
    openLink($this->actingAs($other), $link)->assertOk()
        ->assertSee('Este enlace es para Vera Ejemplo (vera@tienda.example).')
        ->assertSee('Antes tienes que salir de tu cuenta.')
        ->assertDontSee('name="password"', false);
    choosePassword($this, $link, newPassword())->assertForbidden()->assertSee('Antes tienes que salir de tu cuenta.');

    $this->assertAuthenticatedAs($other);
    assertStillInactive($person, $before);
});

test('CA-60: un enlace que ya no vale no activa nada', function (Closure $makeDead) {
    $this->freezeSecond();
    $person = newcomer();
    $link = $makeDead($this, $person);
    $before = DB::table('people')->orderBy('id')->get()->toArray();

    $opened = openLink($this, $link)->assertNotFound()->assertSee(DEAD_LINK)->assertDontSee('name="password"', false);
    $sent = choosePassword($this, $link, newPassword())->assertNotFound()->assertSee(DEAD_LINK);

    $this->assertGuest();
    expect(DB::table('people')->orderBy('id')->get()->toArray())->toEqual($before)
        ->and($opened->getContent())->not->toContain($person->email)
        ->and($sent->getContent())->not->toContain($person->email);
})->with([
    'usado' => function (TestCase $test, Person $person): string {
        $link = linkFor($person);
        choosePassword($test, $link, newPassword('la primera frase larga'))->assertRedirect();
        auth()->logout();

        return $link;
    },
    'caducado' => function (TestCase $test, Person $person): string {
        $link = linkFor($person);
        $test->travel(8)->days();

        return $link;
    },
    'sustituido' => function (TestCase $test, Person $person): string {
        $link = linkFor($person);
        linkFor($person);

        return $link;
    },
    'inventado' => fn (): string => '/activar#'.str_repeat('a', 64),
]);

test('RF-04: abrir el enlace no lo gasta', function () {
    $person = newcomer();
    $link = linkFor($person);

    $before = accountState($person);
    $this->get('/activar')->assertOk();
    openLink($this, $link)->assertOk();
    openLink($this, $link)->assertOk();

    assertStillInactive($person, $before);
    choosePassword($this, $link, newPassword())->assertRedirect('/proyectos');
});

test('RF-04: al regenerar el enlace, el anterior deja de valer', function (bool $activated, int $hours) {
    $this->freezeSecond();
    [$organization, $person] = organizationWithAdmin(activated: $activated);
    $old = linkFor($person);

    $response = $this->actingAs(holdByAdminOrExisting())
        ->post("/organizaciones/{$organization->id}/administradores/{$person->id}/enlace")->assertOk();
    $new = shownLink($response);
    auth()->logout();

    expect($new)->not->toBe($old)
        ->and(ActivationLink::query()->where('person_id', $person->id)->sole()->expires_at->equalTo(now()->addHours($hours)))->toBeTrue();
    openLink($this, $old)->assertNotFound();
    openLink($this, $new)->assertOk();
})->with(['sin activar' => [false, 168], 'ya activada' => [true, 48]]);

test('CA-64: quien olvida su contraseña elige otra', function () {
    [, $person] = organizationWithAdmin(admin: ['email' => 'leo@norte.example'], activated: true);
    $otherDevice = device($this);
    $otherDevice('POST', '/entrar/password', credentials())->assertRedirect('/proyectos');
    $otherDevice('GET', '/proyectos')->assertOk();
    $link = linkFor($person);

    $here = device($this);
    $here('POST', '/activar/enlace', ['link' => $link])->assertOk();
    $here('POST', '/activar/contrasena', ['link' => $link, ...newPassword()])->assertRedirect('/proyectos');
    $here('GET', '/proyectos')->assertOk();

    $otherDevice('GET', '/proyectos')->assertRedirect('/entrar');
    $otherDevice('POST', '/entrar/password', credentials())->assertSessionHasErrors('login');
    expect(Hash::check(NEW_PASSWORD, $person->fresh()->password))->toBeTrue();
});

test('RF-04: regenerar el enlace no cambia la contraseña', function () {
    [, $person] = organizationWithAdmin(admin: ['email' => 'leo@norte.example'], activated: true);

    linkFor($person);

    signIn($this)->assertRedirect('/proyectos');
    $this->assertAuthenticatedAs($person);
});

// La parte de «ver» el registro llega con la lista de personas, en la fase 2.
test('RF-04: cada enlace dado y usado queda apuntado en orden', function () {
    $this->freezeSecond();
    [$organization, $person] = organizationWithAdmin(activated: true);
    $admin = holdByAdmin();
    $regenerate = fn () => $this->actingAs($admin)->post("/organizaciones/{$organization->id}/administradores/{$person->id}/enlace")->assertOk();

    $link = shownLink($regenerate());
    // Otro navegador para quien lo usa, y después otro para quien lo vuelve a dar.
    auth()->logout();
    $this->flushSession();
    $this->travel(1)->hours();
    choosePassword($this, $link, newPassword())->assertRedirect();
    auth()->logout();
    $this->flushSession();
    $this->travel(1)->hours();
    $regenerate();

    $events = LinkEvent::query()->orderBy('id')->get();
    expect($events->map(fn (LinkEvent $event) => [$event->type, $event->actor_id, $event->person_id, $event->organization_id])->all())->toBe([
        [LinkEventType::Given, $admin->id, $person->id, $organization->id],
        [LinkEventType::Used, $person->id, $person->id, $organization->id],
        [LinkEventType::Given, $admin->id, $person->id, $organization->id],
    ])
        ->and($events[0]->occurred_at->diffInHours($events[2]->occurred_at))->toEqual(2)
        // Ni el enlace ni su huella.
        ->and(json_encode(DB::table('link_events')->get()))->not->toContain(secretOf($link))->not->toContain(hash('sha256', secretOf($link)));
});

test('RF-04: el registro de enlaces no se cambia ni se borra', function (string $statement) {
    [, $person] = organizationWithAdmin();
    linkFor($person);
    $before = DB::table('link_events')->get()->toArray();

    // En una transacción aparte: tras el error, PostgreSQL no deja seguir en la de la prueba.
    expect(fn () => DB::transaction(fn () => DB::statement($statement)))->toThrow(QueryException::class, 'El registro de enlaces solo crece');

    expect(DB::table('link_events')->get()->toArray())->toEqual($before);
})->with([
    "UPDATE link_events SET type = 'used'",
    'DELETE FROM link_events',
    'TRUNCATE link_events',
]);

test('C5: los tipos del registro son los que admite la base de datos', function () {
    $check = DB::selectOne("SELECT pg_get_constraintdef(oid) AS definition FROM pg_constraint WHERE conname = 'link_events_type_check'");
    preg_match_all("/'([a-z_]+)'/", $check->definition, $values);

    expect($values[1])->toEqualCanonicalizing(array_column(LinkEventType::cases(), 'value'));
});

test('RF-04: sin activar la cuenta no se entra', function () {
    newcomer(['email' => 'leo@norte.example']);

    signIn($this)->assertRedirect('/entrar')
        ->assertSessionHasErrors(['login' => 'No hemos podido entrar. Revisa el correo y la contraseña.']);

    $this->assertGuest();
});

test('RF-04: solo se guarda la huella del enlace', function () {
    $link = linkFor(newcomer());

    $stored = json_encode(DB::table('activation_links')->get());

    expect($stored)->toContain(hash('sha256', secretOf($link)))->not->toContain(secretOf($link));
});

test('RF-04: se puede pegar el enlace, el mensaje entero o solo el secreto', function (Closure $paste) {
    $link = linkFor(newcomer());

    $this->post('/activar/enlace', ['link' => $paste($link)])->assertOk()->assertSee('Elige tu contraseña');
})->with([
    'el enlace' => fn (string $link): string => "https://holdby.example{$link}",
    'el mensaje, con los saltos de línea que quita el campo' => fn (string $link): string => "Abre este enlace para que elijas tu contraseña:https://holdby.example{$link}Vale hasta el 5 de enero de 2027",
    'el mensaje de alguien cuyo nombre parece un secreto' => fn (string $link): string => 'Hola, '.str_repeat('a', 64).". Abre este enlace: https://holdby.example{$link}",
    'un enlace antiguo con ese nombre delante' => fn (string $link): string => str_repeat('a', 64).' https://holdby.example/activar/'.secretOf($link),
    'el secreto con espacios' => fn (string $link): string => ' '.secretOf($link).' ',
    'en mayúsculas' => fn (string $link): string => strtoupper($link),
]);

test('RF-04: un enlace antiguo dice que se pida otro', function () {
    config(['session.driver' => 'database']);
    $person = newcomer();
    $secret = secretOf(linkFor($person));
    $before = accountState($person);

    $this->get("/activar/{$secret}")->assertNotFound()
        ->assertSee('Este enlace es de los antiguos y ya no se abre. Pide otro a quien te lo envió.')
        ->assertDontSee($secret)
        // El secreto aún vale: que el navegador no lo repita al pedir los estilos ni lo guarde.
        ->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex')
        ->assertHeader('Cache-Control', 'no-store, private');

    assertStillInactive($person, $before);
    expect(DB::table('sessions')->count())->toBe(0);
});

// El secreto que quedó en registros e historiales sigue sirviendo mientras tanto.
test('RF-04: un enlace antiguo vale pegado hasta que caduca o se regenera', function () {
    $this->freezeSecond();
    $person = newcomer();
    $old = fn (): string => 'https://holdby.example/activar/'.secretOf(linkFor($person));
    $open = fn (string $link) => $this->post('/activar/enlace', ['link' => $link]);

    $regenerated = $old();
    $open($regenerated)->assertOk()->assertSee('Elige tu contraseña');
    $expired = $old();
    $open($regenerated)->assertNotFound()->assertSee(DEAD_LINK);

    $open($expired)->assertOk();
    $this->travel(7)->days();
    $open($expired)->assertNotFound()->assertSee(DEAD_LINK);
});

// El navegador no guarda lo pegado ni lo vuelve a poner al ir atrás.
test('RF-04: el campo del enlace no se autocompleta', function () {
    $this->get('/activar')->assertOk()->assertSeeHtmlInOrder(['name="link"', 'autocomplete="off"']);
});

test('RF-04: sin pegar nada, la página lo pide', function (array $data) {
    $this->post('/activar/enlace', $data)->assertUnprocessable()
        ->assertSee('id="link-error">Pega tu enlace.', false)->assertDontSee('name="password"', false);
})->with(['vacío' => [['link' => '  ']], 'sin el campo' => [[]], 'una lista en lugar de un texto' => [['link' => ['x']]]]);

test('CA-60: lo que no es un enlace de activación tampoco activa nada', function (Closure $wrong) {
    $wrong = $wrong(linkFor(newcomer()));

    $this->post('/activar/enlace', ['link' => $wrong])->assertNotFound()->assertSee(DEAD_LINK);
    $this->post('/activar/contrasena', ['link' => $wrong, ...newPassword()])->assertNotFound()->assertSee(DEAD_LINK);
    $this->assertGuest();
})->with([
    'cortado' => fn (string $link): string => substr($link, 0, -1),
    'con una letra de más' => fn (string $link): string => $link.'a',
    'otra dirección' => fn (): string => 'https://holdby.example/entrar',
]);

test('CA-60: con otra cuenta abierta, un enlace que ya no vale se dice igual', function () {
    [, $other] = organizationWithAdmin('Tienda Sur', activated: true);
    $dead = '/activar#'.str_repeat('a', 64);

    openLink($this->actingAs($other), $dead)->assertNotFound()->assertSee(DEAD_LINK);
    choosePassword($this, $dead, newPassword())->assertNotFound()->assertSee(DEAD_LINK);
});

// Intro en la barra de direcciones mientras se elige la contraseña.
test('RF-04: volver a pedir la dirección de la activación dice que se vuelva a abrir el enlace', function (string $uri) {
    $this->get($uri)->assertStatus(405)->assertSee('No se ha hecho nada. Vuelve a abrir tu enlace.')->assertDontSee('Ir a la portada');
})->with(['/activar/enlace', '/activar/contrasena']);

test('RF-04: sin enlace no se guarda ninguna contraseña', function () {
    $person = newcomer();
    linkFor($person);
    $before = accountState($person);

    $this->post('/activar/contrasena', newPassword())->assertNotFound()->assertSee(DEAD_LINK);

    assertStillInactive($person, $before);
});

// Mientras vale, el enlace equivale a la cuenta.
test('RF-04: el enlace no queda en la sesión ni en los registros, ni se envía a otras páginas', function () {
    $logged = new ArrayObject;
    Event::listen(MessageLogged::class, function (MessageLogged $log) use ($logged): void {
        $logged[] = $log->message.' '.print_r($log->context, true);
    });
    $link = linkFor(newcomer());
    $token = secretOf($link);
    $browser = device($this);
    $sessions = fn (): string => DB::table('sessions')->pluck('payload')->map(base64_decode(...))->implode(' ');

    foreach ([
        $browser('GET', '/activar')->assertOk(),
        $browser('POST', '/activar/enlace', ['link' => $link])->assertOk(),
        $browser('POST', '/activar/contrasena', ['link' => $link, ...newPassword('corta')])->assertUnprocessable(),
    ] as $page) {
        $page->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex');
        expect($page->headers->get('Cache-Control'))->toContain('no-store');
    }
    expect($sessions())->not->toBe('')->not->toContain($token);
    // Con cualquier nivel.
    expect(implode("\n", $logged->getArrayCopy()))->not->toContain($token);
});

test('RNF-05: el enlace no se puede adivinar', function () {
    $person = newcomer();
    $token = secretOf(linkFor($person));

    // 32 bytes al azar, y otros cada vez.
    expect($token)->toMatch('/\A[0-9a-f]{64}\z/')
        ->and(secretOf(linkFor($person)))->not->toBe($token);
});

test('RNF-05: ni la contraseña ni la huella del enlace salen al convertir en texto a una persona o su enlace', function () {
    $person = person();
    linkFor($person);
    $link = ActivationLink::query()->where('person_id', $person->id)->sole();

    expect($person->toJson())->toContain($person->email)->not->toContain('password')
        ->and($link->toJson())->toContain('expires_at')->not->toContain('token_hash');
});

test('RF-04: con la sesión caducada, la activación dice que se vuelva a abrir el enlace', function () {
    $person = newcomer();
    $link = linkFor($person);
    $this->app->detectEnvironment(fn (): string => 'local');

    $before = accountState($person);
    choosePassword($this, $link, newPassword())->assertStatus(419)
        ->assertSee('No se ha hecho lo que pedías. Vuelve a abrir tu enlace.')
        ->assertDontSee(secretOf($link));

    assertStillInactive($person, $before);
});

// La sesión de un navegador deja de valer si la contraseña cambió en otro: al abrir ahí un enlace no se le
// manda a la entrada, que apuntaría la dirección del enlace en la sesión.
test('RF-04: un navegador con la sesión caducada abre el enlace sin que quede guardado', function () {
    [, $person] = organizationWithAdmin(admin: ['email' => 'leo@norte.example'], activated: true);
    $browser = device($this);
    $browser('POST', '/entrar/password', credentials())->assertRedirect('/proyectos');
    $person->update(['password' => 'cambiada en otro equipo']);
    $link = linkFor($person);

    // Al mandarlo a la entrada, el navegador se llevaría allí el secreto.
    $browser('GET', '/activar')->assertOk()->assertDontSee('name="_token" value=""', false);
    $page = $browser('POST', '/activar/enlace', ['link' => $link])->assertOk()->assertSee('name="password"', false)->assertDontSee('name="_token" value=""', false);

    expect(DB::table('sessions')->pluck('payload')->map(base64_decode(...))->implode(' '))->not->toContain(secretOf($link))
        ->and($page->headers->get('Referrer-Policy'))->toBe('no-referrer');
    $browser('GET', '/proyectos')->assertRedirect('/entrar');
});

test('RF-04: sin repetir la contraseña no se activa', function () {
    $person = newcomer();
    $link = linkFor($person);

    $before = accountState($person);
    choosePassword($this, $link, ['password' => NEW_PASSWORD])
        ->assertUnprocessable()->assertSee('id="password_confirmation-error">Repite la contraseña.', false);
    assertStillInactive($person, $before);
});

test('RF-04: un navegador con la sesión caducada también puede enviar la contraseña', function () {
    [, $person] = organizationWithAdmin(admin: ['email' => 'leo@norte.example'], activated: true);
    $browser = device($this);
    $browser('POST', '/entrar/password', credentials())->assertRedirect('/proyectos');
    $person->update(['password' => 'cambiada en otro equipo']);
    $link = linkFor($person);

    $browser('POST', '/activar/contrasena', ['link' => $link, ...newPassword()])->assertRedirect('/proyectos');

    expect(Hash::check(NEW_PASSWORD, $person->fresh()->password))->toBeTrue();
});

// Sin los bloqueos, un mismo enlace deja entrar a varios a la vez.
test('RF-04: al usar el enlace se bloquean la persona y después el enlace', function () {
    $person = newcomer();
    $link = linkFor($person);
    $locked = lockedRows();

    choosePassword($this, $link, newPassword())->assertRedirect('/proyectos');

    $rows = $locked->getArrayCopy();
    expect(array_column($rows, 0))->toBe(['people', 'activation_links'])
        ->and(array_column($rows, 2))->toBe([true, true])
        ->and($rows[0][1])->toBe([$person->id])
        ->and($rows[1][1][0])->toBe(hash('sha256', secretOf($link)));
});

test('RF-04: si el enlace se gasta mientras se espera a la persona, no activa nada', function () {
    $person = newcomer();
    $link = linkFor($person);
    // Otra petición usa el enlace después de leerlo y antes de bloquearlo.
    DB::listen(function ($query): void {
        if (str_contains($query->sql, 'from "people"') && str_ends_with($query->sql, 'for update')) {
            DB::table('activation_links')->delete();
        }
    });

    choosePassword($this, $link, newPassword())->assertNotFound()->assertSee(DEAD_LINK);

    expect($person->fresh()->activated_at)->toBeNull()
        ->and($person->fresh()->password)->toBe($person->password)
        ->and(LinkEvent::query()->where('type', 'used')->exists())->toBeFalse();
});

test('RF-04: el mensaje lleva la dirección pública de la app, no la de la petición', function () {
    config(['app.url' => 'https://holdby.example']);

    $response = $this->actingAs(holdByAdmin())->post('http://otra-direccion.example/organizaciones', [
        'organization_name' => 'Tienda Norte', 'admin_name' => 'Vera Ejemplo', 'admin_email' => 'vera@tienda.example',
    ])->assertOk();

    $response->assertSee('https://holdby.example/activar#')->assertDontSee('otra-direccion.example/activar');
});

test('RF-04: una contraseña rellenada con espacios se rechaza', function (string $password) {
    $person = newcomer();
    $link = linkFor($person);

    $before = accountState($person);
    choosePassword($this, $link, newPassword($password))->assertUnprocessable()->assertSee('id="password-error"', false);

    assertStillInactive($person, $before);
})->with(['password    ', str_repeat("\u{00A0}", 12), str_repeat("\u{200B}", 12)]);

test('RF-04: la contraseña se guarda con sus espacios, tal como se escribe', function () {
    $person = newcomer();
    $password = "  una frase bien larga\u{00A0} ";

    choosePassword($this, linkFor($person), newPassword($password))->assertRedirect('/proyectos');

    expect(Hash::check($password, $person->fresh()->password))->toBeTrue()
        ->and(Hash::check(trim($password), $person->fresh()->password))->toBeFalse();
});

// Una cadena con la forma de una huella no puede guardarse como si ya fuera la suya: nadie entraría con ella.
test('RF-04: una contraseña con forma de huella se guarda como cualquier otra', function (int $rounds) {
    $person = newcomer();
    $password = password_hash('otra cosa', PASSWORD_BCRYPT, ['cost' => $rounds]);

    choosePassword($this, linkFor($person), newPassword($password))->assertRedirect('/proyectos');

    expect(Hash::check($password, $person->fresh()->password))->toBeTrue();
})->with(['con el coste de la app' => 4, 'con otro coste' => 5]);
