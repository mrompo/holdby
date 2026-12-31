<?php

// Con qué nombre se puede abrir HoldBy (RNF-16): el de su dirección pública.

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config(['app.url' => 'https://holdby.example', 'app.debug' => false]);
    $this->app->detectEnvironment(fn (): string => 'production');
});

/** Abre una página con ese nombre en la petición. Las ayudas de Laravel lo cambian por el suyo. */
function openAs(string $host, string $uri, string $method = 'GET'): TestResponse
{
    $request = Request::create($uri, $method);
    $request->headers->set('HOST', $host);

    return TestResponse::fromBaseResponse(app(Kernel::class)->handle($request));
}

test('RNF-16: con un nombre que no es el de HoldBy no se abre nada', function (string $method, string $uri, string $host) {
    $page = openAs($host, $uri, $method);

    $page->assertStatus(400)->assertSee('La dirección no es la de HoldBy')->assertHeader('X-Frame-Options', 'DENY')
        // Nada de la página lleva al nombre inventado.
        ->assertSee('href="https://holdby.example"', false)->assertDontSee('mala')
        ->assertHeaderMissing('Location')->assertHeaderMissing('Set-Cookie');
})->with([
    'una página pública' => ['GET', '/entrar', 'mala.example'],
    'una que manda a entrar' => ['GET', '/personas', 'mala.example'],
    'un formulario' => ['POST', '/entrar/password', 'mala.example'],
    'una que no existe' => ['GET', '/no-existe', 'mala.example'],
    'un nombre que solo se le parece' => ['GET', '/entrar', 'holdby.example.mala.example'],
    'un subdominio' => ['GET', '/entrar', 'mala.holdby.example'],
    'un nombre imposible' => ['GET', '/entrar', 'mala"><x'],
]);

test('RNF-16: con su nombre se abre, con mayúsculas o con puerto', function (string $host) {
    openAs($host, '/entrar')->assertOk();
})->with(['holdby.example', 'HoldBy.example', 'holdby.example:8443']);

// La misma página sale con cualquier petición mal escrita, y no puede decir que la dirección es de otro.
test('RNF-16: una petición mal escrita con el nombre bueno no dice que la dirección sea otra', function () {
    openAs('holdby.example', '/%ff')->assertStatus(400)->assertSee('o la petición no está bien escrita');
});

// Quien aloja la app la llama por su dirección interna.
test('RNF-16: la comprobación del sistema responde con cualquier nombre', function (string $host) {
    $response = openAs($host, '/health');

    expect($response->json('version'))->toBe(config('holdby.version'));
})->with(['10.0.0.7:8000', 'comprobador.example']);

test('RNF-16: al desarrollar vale cualquier nombre', function () {
    $this->app->detectEnvironment(fn (): string => 'local');

    openAs('127.0.0.1:8000', '/entrar')->assertOk();
});
