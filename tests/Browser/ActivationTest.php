<?php

// El enlace de activación, en un navegador de verdad y con las protecciones puestas: el secreto va detrás de la
// almohadilla, que el navegador no envía al servidor (RF-04).

use App\Infrastructure\Access\Person;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Pest\Browser\ServerManager;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Screens.php';

const WITHOUT_SCRIPTS = [...PROTECTED_BROWSER, 'javaScriptEnabled' => false];

/** La barra de direcciones y todo lo que esta pestaña recuerda haber abierto. */
const SEEN_ADDRESSES = '() => [location.href, ...navigation.entries().map((entry) => entry.url)].join(" ")';

/** Después de responder: si la página se va antes, el controlador del navegador a veces repite la orden y retrocede dos. */
const GO_BACK = '() => { setTimeout(() => history.back()); }';

/**
 * Las direcciones que el navegador pide a la app a partir de ahora, y las que dice que venía de ver.
 *
 * @return ArrayObject<int, string>
 */
function requestedAddresses(): ArrayObject
{
    $addresses = new ArrayObject;
    Event::listen(RequestHandled::class, function (RequestHandled $event) use ($addresses): void {
        $addresses[] = $event->request->method().' '.$event->request->fullUrl().' '.$event->request->headers->get('Referer');
    });

    return $addresses;
}

/** La dirección completa: con solo la ruta, Pest quita lo que va detrás de la almohadilla. */
function address(string $link): string
{
    return ServerManager::instance()->http()->rewrite('/').ltrim($link, '/');
}

test('RF-04: el secreto no aparece en ninguna dirección que se pide al servidor', function (array $options) {
    $person = organizationWithAdmin()[1];
    $link = linkFor($person);
    $addresses = requestedAddresses();

    $page = visit(address($link), $options);
    if ($options === WITHOUT_SCRIPTS) {
        $page->fill('link', address($link))->press('Continuar');
    }
    $page->fill('password', 'corta')->fill('password_confirmation', 'corta')->press('Guardar y entrar')
        ->assertSee('Usa 12 caracteres como mínimo')
        ->fill('password', 'una frase bien larga')->fill('password_confirmation', 'una frase bien larga')->press('Guardar y entrar')
        ->assertPathIs('/proyectos');

    $all = implode("\n", $addresses->getArrayCopy());
    expect($all)->toContain('GET ')->toContain('/activar ')->toContain('POST ')->toContain('/proyectos')
        ->not->toContain(secretOf($link));
})->with(['con JavaScript' => [PROTECTED_BROWSER], 'sin JavaScript' => [WITHOUT_SCRIPTS]]);

test('RF-04: al abrir el enlace no hay que pegar nada', function () {
    $person = organizationWithAdmin()[1];

    $page = visit(address(linkFor($person)), PROTECTED_BROWSER);

    $page->assertSee('Elige tu contraseña')->assertDontSee('Pega aquí el enlace')
        ->fill('password', 'una frase bien larga')->fill('password_confirmation', 'una frase bien larga')->press('Guardar y entrar')
        ->assertPathIs('/proyectos')->assertNoJavaScriptErrors();
    expect(Hash::check('una frase bien larga', $person->fresh()->password))->toBeTrue();
});

test('RF-04: al abrir otro enlace en la misma pestaña tampoco hay que pegar nada', function () {
    $secret = secretOf(linkFor(organizationWithAdmin()[1]));
    $page = visit('/activar', PROTECTED_BROWSER)->assertSee('Pega aquí el enlace');

    $page->script("() => { location.hash = '{$secret}'; }");
    $page->assertSee('Elige tu contraseña');

    // Con «atrás» se ve la página de pegar, sin rastro del enlace.
    $page->script(GO_BACK);
    $page->assertSee('Pega aquí el enlace')->assertDontSee('Abriendo tu enlace')->assertValue('link', '');
    expect($page->script(SEEN_ADDRESSES))->not->toContain($secret);
});

test('RF-04: sin JavaScript se activa pegando el enlace', function () {
    $person = organizationWithAdmin()[1];
    $link = linkFor($person);

    $page = visit(address($link), WITHOUT_SCRIPTS);

    $page->assertSee('Pega aquí el enlace')->assertDontSee('Elige tu contraseña')
        ->fill('link', address($link))->press('Continuar')
        ->fill('password', 'una frase bien larga')->fill('password_confirmation', 'una frase bien larga')->press('Guardar y entrar')
        ->assertPathIs('/proyectos');
    expect(Hash::check('una frase bien larga', $person->fresh()->password))->toBeTrue();
});

test('RF-04: el secreto desaparece de la barra de direcciones', function () {
    $link = linkFor(organizationWithAdmin()[1]);

    $page = visit('/entrar', PROTECTED_BROWSER)->assertSee('Entrar')->navigate(address($link))->assertSee('Elige tu contraseña');

    expect($page->script(SEEN_ADDRESSES))->toContain('/activar')->not->toContain(secretOf($link));

    $page->script(GO_BACK);
    // Se espera a ver la entrada: dejar de ver la otra página pasa también mientras carga, y entonces no se puede leer.
    $page->assertSee('Correo');
    expect($page->script(SEEN_ADDRESSES).$page->content())->toContain('/entrar')->not->toContain(secretOf($link));
});

// El navegador de las pruebas no guarda la página al salir de ella, como hacen otros: se imita su aviso.
test('RF-04: si el navegador enseña la página tal como se dejó, se puede volver a pegar', function () {
    $secret = secretOf(linkFor(organizationWithAdmin()[1]));
    $page = visit('/activar', PROTECTED_BROWSER)->assertSee('Pega aquí el enlace');

    $page->script("() => { HTMLFormElement.prototype.submit = () => {}; location.hash = '{$secret}'; }");
    $page->assertSee('Abriendo tu enlace')->assertDontSee('Pega aquí el enlace')->assertValue('link', $secret);

    $page->script("() => { dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true })); }");
    $page->assertSee('Pega aquí el enlace')->assertDontSee('Abriendo tu enlace')->assertValue('link', '');
});

test('RF-04: ir al contenido con el teclado no se toma por un enlace', function () {
    $page = visit('/activar', PROTECTED_BROWSER);

    $page->keys('.page-skip', 'Enter')->assertSee('Pega aquí el enlace')->assertDontSee('ya no vale');
    $page->assertScript('location.hash', '#contenido');
});

test('RF-04: de crear a la persona a recuperar su contraseña, con teclado y en un móvil', function (array $options) {
    [, $admin] = orgAdmin();
    $scripts = $options === PROTECTED_BROWSER;
    // Rellena los campos en orden y envía con Intro, sin usar el ratón.
    $write = function ($page, array $fields): void {
        foreach ($fields as $field => $value) {
            $page->keys("[name={$field}]", str_split($value));
        }
        $page->keys('[name='.array_key_last($fields).']', 'Enter');
    };
    $fits = fn ($page) => $page->assertScript('document.documentElement.scrollWidth <= innerWidth');
    $open = function (string $given) use ($options, $scripts, $write, $fits) {
        $page = visit($given, $options)->resize(360, 740);
        if (! $scripts) {
            $fits($page->assertSee('Pega aquí el enlace'));
            $write($page, ['link' => $given]);
        }

        return $fits($page->assertSee('Elige tu contraseña'));
    };

    $this->actingAs($admin);
    $page = visit('/personas', $options)->resize(360, 740);
    $write($page, ['name' => 'Nico', 'email' => 'nico@tienda.example']);
    $fits($page->assertSee('Persona creada'));
    $given = (string) $page->value('#activation-link');
    auth()->logout();

    $page = $open($given);
    $write($page, ['password' => 'una frase bien larga', 'password_confirmation' => 'una frase bien larga']);
    $page->assertPathIs('/proyectos');
    auth()->logout();

    $person = Person::findByEmail('nico@tienda.example');
    asPerson($this, $admin);
    $page = visit("/personas/{$person->id}", $options)->resize(360, 740);
    $page->keys('form[action$="/enlace"] button', 'Enter')->assertSee('Enlace nuevo');
    $given = (string) $page->value('#activation-link');
    auth()->logout();

    $page = $open($given);
    $write($page, ['password' => 'otra frase bien larga', 'password_confirmation' => 'otra frase bien larga']);
    $page->assertPathIs('/proyectos');
    expect(Hash::check('otra frase bien larga', $person->fresh()->password))->toBeTrue();
})->with(['con JavaScript' => [PROTECTED_BROWSER], 'sin JavaScript' => [WITHOUT_SCRIPTS]]);
