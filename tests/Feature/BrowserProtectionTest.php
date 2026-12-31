<?php

// Lo que protege a quien usa HoldBy en su navegador (RNF-16): la cookie y las cabeceras. La imagen de producción se
// comprueba en scripts/test-image.sh, y que las pantallas sigan funcionando, en tests/Browser.

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\TestCase;

require_once __DIR__.'/../Configuration.php';
require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';

beforeEach(fn () => $this->freezeTime());

/** Las reglas de la política de contenido, por su nombre. */
function contentPolicy(TestResponse $response): array
{
    $rules = [];

    foreach (explode(';', (string) $response->headers->get('Content-Security-Policy')) as $rule) {
        [$name, $sources] = [...explode(' ', trim($rule), 2), ''];
        $rules[$name] = $sources;
    }

    return $rules;
}

test('RNF-16: la cookie de sesión lleva el nombre de HoldBy', function (?string $appName) {
    config(['session' => configurationWith('session', ['APP_NAME' => $appName, 'SESSION_COOKIE' => null])]);

    $names = array_map(fn (Cookie $cookie): string => $cookie->getName(), $this->get('/entrar')->headers->getCookies());

    expect($names)->toContain('holdby-session');
})->with(['sin nombre' => null, 'con otro' => 'Tablero']);

test('RNF-16: con una dirección pública segura, la cookie solo viaja por HTTPS', function (string $url, bool $isSecure) {
    config(['session' => configurationWith('session', ['APP_URL' => $url, 'SESSION_SECURE_COOKIE' => null])]);

    $cookies = $this->get('http://localhost/entrar')->headers->getCookies();

    expect($cookies)->not->toBeEmpty();
    foreach ($cookies as $cookie) {
        expect($cookie->isSecure())->toBe($isSecure);
    }
})->with([
    'segura' => ['https://holdby.example', true],
    'en local' => ['http://localhost:8000', false],
]);

test('RNF-16: todas las páginas llevan las protecciones del navegador', function (string $uri, int $status, bool $signedIn) {
    if ($signedIn) {
        $this->actingAs(person());
    }

    $page = $this->get($uri)->assertStatus($status)
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'same-origin');

    $nonce = "'nonce-".Vite::cspNonce()."'";
    expect(contentPolicy($page))->toBe([
        'default-src' => "'self'",
        'script-src' => "'self' {$nonce}",
        'style-src' => "'self' {$nonce}",
        'img-src' => "'self' data:",
        'object-src' => "'none'",
        'base-uri' => "'none'",
        'form-action' => "'self'",
        'frame-ancestors' => "'none'",
    ]);
})->with([
    'la portada' => ['/', 200, false],
    'la entrada' => ['/entrar', 200, false],
    'una con cuenta' => ['/proyectos', 200, true],
    'una redirección' => ['/proyectos', 302, false],
    'un error' => ['/no-existe', 404, false],
    'la comprobación del servicio' => ['/health', 503, false],
]);

test('RNF-16: la página de mantenimiento y la de un fallo también llevan las protecciones', function (Closure $open, int $status) {
    config(['app.debug' => false]);

    $page = $open($this)->assertStatus($status)->assertHeader('X-Frame-Options', 'DENY');

    expect(contentPolicy($page))->toHaveKey('script-src');
})->with([
    'mantenimiento' => [function (TestCase $test): TestResponse {
        // En memoria: con el archivo de siempre, la app que se esté usando también entraría en mantenimiento.
        config(['app.maintenance' => ['driver' => 'cache', 'store' => 'array']]);
        $test->artisan('down');

        return $test->get('/entrar');
    }, 503],
    'un fallo' => [function (TestCase $test): TestResponse {
        Route::get('/rota', fn () => throw new RuntimeException);

        return $test->get('/rota');
    }, 500],
]);

// La página de fallos de Laravel, que solo sale al desarrollar, lleva sus guiones y estilos dentro.
test('RNF-16: al desarrollar, la página de un fallo se puede leer', function () {
    config(['app.debug' => true]);
    Route::get('/rota', fn () => throw new RuntimeException('Fallo de prueba'));

    $this->get('/rota')->assertStatus(500)->assertSee('Fallo de prueba')
        ->assertHeaderMissing('Content-Security-Policy')->assertHeader('X-Frame-Options', 'DENY');
    // Lo demás se prueba con la política puesta, para que un guion bloqueado se vea antes de publicar.
    $this->get('/entrar')->assertHeader('Content-Security-Policy');
});

test('RNF-16: el valor de un solo uso cambia en cada página', function () {
    $nonces = array_map(fn (): string => contentPolicy($this->get('/entrar'))['script-src'], range(1, 3));

    expect(array_unique($nonces))->toHaveCount(3);
});

test('RNF-16: el navegador recuerda que HoldBy va por HTTPS', function () {
    config(['app.url' => 'https://holdby.example']);
    $this->get('/entrar')->assertHeader('Strict-Transport-Security', 'max-age=31536000');

    config(['app.url' => 'http://localhost:8000']);
    $this->get('/entrar')->assertHeaderMissing('Strict-Transport-Security');
});

// PHP la añade fuera de Laravel: aquí se mira la configuración de la imagen, y las respuestas, en scripts/test-image.sh.
test('RNF-16: las respuestas no dicen la versión de PHP', function () {
    expect((bool) ini_get('expose_php'))->toBeFalse()
        ->and($this->get('/')->headers->all())->not->toHaveKey('x-powered-by');
});

// Si no, el navegador bloquearía por no seguras las hojas de estilo y los formularios.
test('RNF-16: con dirección HTTPS, la página lo pide todo por HTTPS aunque el proxy no diga nada', function () {
    config(['app.url' => 'https://holdby.example']);

    $page = (string) $this->get('http://holdby.example/entrar')->assertOk()->getContent();

    expect($page)->toContain('action="https://holdby.example/entrar/password"')->toContain('href="https://holdby.example/css/')
        ->not->toContain('http://holdby.example');
});

test('RNF-16: con dirección HTTPS, un formulario que se actualiza sin recargarse también lo pide todo así', function () {
    config(['app.url' => 'https://holdby.example']);
    [, $ana] = orgAdmin();
    $project = project($ana, $ana);

    $page = (string) $this->actingAs($ana)->get("http://holdby.example/proyectos/{$project->id}/bloqueos/nuevo")->assertOk()->getContent();

    // Sin servidor en la dirección, va al de la página.
    expect($page)->toContain('/livewire')->toMatch('#data-update-uri="(https://holdby\.example)?/livewire-#')->not->toContain('http://holdby.example');
});

// Laravel apunta la página pedida tal como llegó, y el navegador no deja que un formulario acabe en otra sin HTTPS.
test('RNF-16: con dirección HTTPS, tras entrar se vuelve por HTTPS a la página pedida', function () {
    config(['app.url' => 'https://holdby.example']);
    person();

    $this->get('http://holdby.example/proyectos')->assertRedirect('https://holdby.example/entrar');

    $this->post('http://holdby.example/entrar/password', credentials())->assertRedirect('https://holdby.example/proyectos');
});
