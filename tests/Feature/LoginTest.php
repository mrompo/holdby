<?php

use App\Application\Access\ActivateAccount;
use App\Application\Access\SetUpHoldByAdmin;
use App\Application\Access\SignIn;
use App\Domain\Access\LinkEventType;
use App\Http\Access\LoginMethod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Testing\TestResponse;
use Tests\FakeLoginMethod;

require_once __DIR__.'/../SignsIn.php';

test('CA-68: la portada lleva a la entrada o a tu página', function () {
    $this->get('/')->assertOk()
        ->assertSee('href="'.route('login').'">Entrar</a>', false)
        ->assertDontSee('Abrir HoldBy');

    $this->actingAs(person())->get('/')->assertOk()
        ->assertSee('href="'.route('projects').'">Abrir HoldBy</a>', false)
        ->assertDontSee('>Entrar</a>', false);
});

test('CA-37: con los datos correctos se llega a «Mis proyectos»', function () {
    $person = person();

    signIn($this)->assertRedirect('/proyectos');

    $this->assertAuthenticatedAs($person);
    $this->get('/proyectos')->assertOk()
        ->assertSee('<title>Mis proyectos · HoldBy</title>', false)
        ->assertSee('Todavía no estás en ningún proyecto')
        ->assertSee('Leo')
        ->assertSee('Salir');
});

test('CA-38: un dato incorrecto no dice cuál falla', function (array $data) {
    person();

    signIn($this, $data)->assertRedirect('/entrar')
        ->assertSessionHasErrors(['login' => 'No hemos podido entrar. Revisa el correo y la contraseña.'])
        ->assertSessionDoesntHaveErrors(['email', 'password']);

    $this->assertGuest();
})->with([
    'un correo sin cuenta' => [['email' => 'nadie@norte.example']],
    'otra contraseña' => [['password' => 'otra contraseña']],
    'un correo con un byte nulo' => [['email' => "leo\0@norte.example"]],
    'un correo que no es texto válido' => [['email' => "leo\xC3@norte.example"]],
    'el correo de la cuenta, un byte nulo y cualquier cosa' => [['email' => "leo@norte.example\0zzz"]],
]);

// Tardar lo mismo no puede depender de la máquina: sin cuenta se hace el mismo cálculo que con ella.
test('CA-38: sin cuenta o sin contraseña se tarda como con ella', function (array $attributes) {
    person($attributes);
    Hash::partialMock()->shouldReceive('make')->once()->with('una contraseña')->andReturn('cifrada');

    signIn($this, ['password' => 'una contraseña'])->assertSessionHasErrors('login');
})->with([
    'un correo sin cuenta' => [['email' => 'vera@norte.example']],
    'una cuenta sin contraseña' => [['password' => null]],
]);

test('RF-33: la persona sin contraseña no entra con ninguna', function () {
    person(['password' => null]);

    signIn($this)->assertSessionHasErrors('login');

    $this->assertGuest();
});

test('RF-33: la entrada dice qué hacer si no se puede entrar', function () {
    $this->get('/entrar')->assertOk()
        ->assertSee('<title>Entrar · HoldBy</title>', false)
        ->assertSee('Si has olvidado tu contraseña o no la tienes, pide un enlace a quien administra tu organización.');
});

test('RF-33: el correo vale con mayúsculas o espacios alrededor', function (string $email) {
    $person = person(['email' => 'Leo@norte.example']);

    signIn($this, ['email' => $email])->assertRedirect('/proyectos');

    $this->assertAuthenticatedAs($person);
})->with(['LEO@Norte.Example', ' leo@norte.example ']);

test('RF-33: lo que falta se avisa junto a su campo', function (string $field, string $message, string $other) {
    person();

    signIn($this, [$field => ''])->assertRedirect('/entrar');

    $this->get('/entrar')
        ->assertSee('id="'.$field.'-error">'.$message, false)
        ->assertSee('aria-describedby="'.$field.'-error"', false)
        ->assertDontSee('id="'.$other.'-error"', false)
        ->assertDontSee('No hemos podido entrar');
    $this->assertGuest();
})->with([
    ['email', 'Escribe tu correo.', 'password'],
    ['password', 'Escribe tu contraseña.', 'email'],
]);

test('RF-33: una lista en lugar de un texto no rompe la entrada', function () {
    person();

    signIn($this, ['email' => ['leo@norte.example']])->assertRedirect('/entrar')->assertSessionHasErrors('email');

    $this->get('/entrar')->assertOk();
});

test('RF-33: tras un error se conserva el correo, pero no la contraseña', function () {
    person();

    signIn($this, ['password' => 'otra contraseña']);

    $this->get('/entrar')->assertSee('value="leo@norte.example"', false)->assertDontSee('otra contraseña');
});

test('CA-39: al salir hay que volver a entrar', function () {
    person();
    $browser = device($this);
    $browser('POST', '/entrar/password', credentials());
    $browser('GET', '/proyectos')->assertOk();

    $browser('POST', '/salir')->assertRedirect('/entrar');

    $browser('GET', '/entrar')->assertSee('Has salido de tu cuenta.');
    $browser('GET', '/proyectos')->assertRedirect('/entrar');
});

test('RF-33: al salir no queda nada de la sesión', function () {
    $this->actingAs(person())->withSession(['borrador' => 'Texto a medias']);
    $this->get('/proyectos')->assertOk();
    [$id, $token] = [session()->getId(), session()->token()];

    $this->post('/salir')->assertRedirect('/entrar')->assertSessionMissing('borrador');

    expect(session()->getId())->not->toBe($id)
        ->and(session()->token())->toBeString()->not->toBeEmpty()->not->toBe($token);
});

test('RF-33: la cookie de la sesión no la lee la página ni la envían otras', function () {
    $cookie = $this->get('/entrar')->getCookie(config('session.cookie'));

    expect($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax')
        // Con https, solo viaja por https.
        ->and($this->get('https://localhost/entrar')->getCookie(config('session.cookie'))->isSecure())->toBeTrue();
});

test('RF-33: salir solo cierra ese equipo', function () {
    person();
    $here = device($this);
    $there = device($this);
    $here('POST', '/entrar/password', credentials());
    $there('POST', '/entrar/password', credentials());

    $here('POST', '/salir');

    $here('GET', '/proyectos')->assertRedirect('/entrar');
    $there('GET', '/proyectos')->assertOk();
});

test('RF-33: la sesión se cierra tras 10 horas sin usarla', function () {
    $this->freezeTime();
    person();
    $browser = device($this);
    $browser('POST', '/entrar/password', credentials());

    $this->travel(9)->hours();
    $browser('GET', '/proyectos')->assertOk();
    // Once horas desde que entró y dos desde la última página: sigue dentro.
    $this->travel(2)->hours();
    $browser('GET', '/proyectos')->assertOk();

    // Diez horas y un segundo desde la última página, no desde que entró.
    $this->travel(10 * 3600 + 1)->seconds();
    $browser('GET', '/proyectos')->assertRedirect('/entrar');
});

test('RF-33: quien ya ha entrado no vuelve a la entrada', function () {
    $this->actingAs(person());

    $this->get('/entrar')->assertRedirect('/proyectos');
    signIn($this)->assertRedirect('/proyectos');
});

test('CA-41: tras entrar se llega a la página que se pidió', function () {
    Route::middleware('web')->get('/otra-pagina', fn () => 'Otra página');
    person();

    $this->get('/otra-pagina?filtro=1')->assertRedirect('/entrar');

    signIn($this)->assertRedirect('/otra-pagina?filtro=1');
});

// Sin esto, quien conozca la sesión de antes de entrar entraría con ella.
test('RF-33: al entrar cambia el identificador de la sesión', function () {
    person();
    $browser = device($this);
    $session = fn (TestResponse $response): ?string => $response->getCookie(config('session.cookie'))?->getValue();
    $before = $session($browser('GET', '/entrar'));

    $after = $session($browser('POST', '/entrar/password', credentials())->assertRedirect('/proyectos'));

    expect($before)->not->toBeEmpty()
        ->and($after)->not->toBeEmpty()->not->toBe($before);
});

test('RF-33: el destino que mande el navegador no cuenta', function () {
    person();
    $elsewhere = ['redirect' => 'https://otra.example', 'intended' => 'https://otra.example'];

    $this->post('/entrar/password?'.http_build_query($elsewhere), [...credentials(), ...$elsewhere])
        ->assertRedirect('/proyectos');
});

test('RF-33: con la sesión caducada, entrar y salir lo explican en español', function (string $uri) {
    $person = person();
    $this->actingAs($person);
    // En las pruebas Laravel no comprueba el testigo del formulario: aquí sí.
    $this->app->detectEnvironment(fn (): string => 'local');

    $this->post($uri, credentials())->assertStatus(419)
        ->assertSee('<title>La página ha caducado · HoldBy</title>', false)
        ->assertSee('No se ha hecho lo que pedías. Ve a la entrada y vuelve a intentarlo.')
        ->assertSee('href="'.route('login').'">Ir a la entrada</a>', false)
        ->assertDontSee('Page Expired');

    // Lo rechazado no cambia nada.
    $this->assertAuthenticatedAs($person);
})->with(['/entrar/password', '/salir']);

test('RF-33: una página con cuenta no se guarda en el navegador', function () {
    $response = $this->actingAs(person())->get('/proyectos');

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

// bcrypt no admite el byte nulo: al calcular falla y al comprobar corta por él.
test('CA-38: una contraseña con un byte nulo recibe lo mismo con y sin cuenta', function (array $data) {
    person();

    signIn($this, $data)->assertRedirect('/entrar')
        ->assertSessionHasErrors(['login' => 'No hemos podido entrar. Revisa el correo y la contraseña.']);

    $this->assertGuest();
    expect(RateLimiter::attempts('login-ip:192.0.2.1'))->toBe(1);
})->with([
    'con cuenta' => [['password' => "a\0b"]],
    'sin cuenta' => [['email' => 'nadie@norte.example', 'password' => "a\0b"]],
    'la buena seguida de cualquier cosa' => [['password' => "contraseña-de-prueba\0cola"]],
    'sin cuenta, y el byte nulo en el correo' => [['email' => "nadie\0@norte.example"]],
]);

// El método de contraseña también lo mira; este es el paso que comparten todos.
test('RF-04: ningún método abre la sesión de una cuenta sin activar', function () {
    person(['activated_at' => null]);

    expect(app(SignIn::class)->handle('leo@norte.example', null))->toBeFalse()
        ->and(auth()->check())->toBeFalse();
});

// Se cambia justo después de que el método lea la cuenta: comprueba la anterior y la sesión ya no vale.
test('RF-04: si la contraseña cambia mientras se entra con la anterior, no se abre sesión', function () {
    holdByAdmin(['password' => 'contraseña-de-prueba']);
    $changed = false;
    DB::listen(function ($query) use (&$changed): void {
        if (! $changed && str_contains($query->sql, 'lower(email)')) {
            $changed = true;
            app(SetUpHoldByAdmin::class)->handle('ada@holdby.example', 'Ada Ejemplo', 'una frase recuperada', recover: true);
        }
    });

    signIn($this, ['email' => 'ada@holdby.example'])->assertRedirect('/entrar')
        ->assertSessionHasErrors(['login' => 'No hemos podido entrar. Revisa el correo y la contraseña.']);

    expect($changed)->toBeTrue();
    $this->assertGuest();
});

test('RF-04: si la cuenta se recupera antes de la entrada automática al activar, no se abre sesión', function () {
    [, $person] = organizationWithAdmin();
    $link = linkFor($person);
    $changed = false;
    DB::listen(function ($query) use (&$changed, $person): void {
        // El apunte de «usado» es lo último de la activación: después viene la entrada.
        if (! $changed && str_starts_with($query->sql, 'insert into "link_events"')
            && in_array(LinkEventType::Used->value, $query->bindings, true)) {
            $changed = true;
            app(ActivateAccount::class)->handle(secretOf(linkFor($person->refresh())), 'una frase recuperada');
        }
    });

    choosePassword($this, $link, ['password' => 'una frase del primero', 'password_confirmation' => 'una frase del primero'])
        ->assertRedirect('/entrar')
        ->assertSessionHasErrors(['login' => 'No hemos podido entrar. Revisa el correo y la contraseña.']);

    expect($changed)->toBeTrue();
    $this->assertGuest();
});

// Sin contraseña no hay huella que comparar; al ponerle una, la sesión de antes no puede quedarse.
test('RF-04: la sesión de una cuenta sin contraseña se cierra cuando se le pone una', function () {
    $this->app->tag([FakeLoginMethod::class], LoginMethod::class);
    View::addNamespace('tests', base_path('tests/views'));
    config(['holdby.login_methods' => ['fake']]);
    holdByAdmin(['password' => null]);
    $browser = device($this);
    $browser('POST', '/entrar/fake', ['email' => 'ada@holdby.example']);
    $browser('GET', '/organizaciones')->assertOk();

    app(SetUpHoldByAdmin::class)->handle('ada@holdby.example', 'Ada Ejemplo', 'una frase recuperada', recover: true);

    $browser('GET', '/organizaciones')->assertRedirect('/entrar');
});
