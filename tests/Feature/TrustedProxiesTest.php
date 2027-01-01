<?php

// A quién cree la app cuando le dicen de dónde viene una visita (RNF-16), que es lo que cuenta el límite de intentos
// (RNF-05).

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

require_once __DIR__.'/../Configuration.php';
require_once __DIR__.'/../SignsIn.php';

const PROXY = '10.0.0.5';

beforeEach(function () {
    $this->freezeTime();
    config(['holdby.trusted_proxies' => ['10.0.0.0/24']]);
});

/** Una visita que llega a la app desde esa dirección, con lo que diga en sus cabeceras. */
function arriving(TestCase $test, string $from, array $headers = []): TestCase
{
    // Las cabeceras de una petición no pasan a la siguiente.
    return $test->flushHeaders()->withServerVariables(['REMOTE_ADDR' => $from])->withHeaders($headers);
}

/** De dónde cree la app que llega y si cree que va por HTTPS. */
function seenBy(TestCase $test): array
{
    Route::get('/quien-llama', fn (Request $request): array => [$request->ip(), $request->isSecure()]);

    return $test->get('http://localhost/quien-llama')->assertOk()->json();
}

test('RNF-16: detrás del proxy de confianza, la app sabe que va por HTTPS', function () {
    $page = arriving($this, PROXY, ['X-Real-IP' => '192.0.2.1', 'X-Forwarded-Proto' => 'https'])
        ->get('http://localhost/entrar')->assertOk();

    $page->assertSee('action="https://localhost/entrar/password"', false)->assertDontSee('http://localhost', false);
    expect($page->getCookie(config('session.cookie'))->isSecure())->toBeTrue()
        ->and(seenBy($this))->toBe(['192.0.2.1', true]);
});

// Si no, el navegador bloquearía por no seguras las hojas de estilo y los formularios. Un proxy dice HTTP cuando hay dos
// seguidos: el de fuera quita el HTTPS y el de dentro cuenta lo que ve.
test('RNF-16: con dirección HTTPS, la página lo pide todo por HTTPS aunque el proxy no diga nada o diga otra cosa', function (array $said) {
    config(['app.url' => 'https://localhost']);

    arriving($this, PROXY, ['X-Real-IP' => '192.0.2.1', ...$said])->get('http://localhost/entrar')->assertOk()
        ->assertSee('action="https://localhost/entrar/password"', false)->assertSee('href="https://localhost/css/', false)
        ->assertDontSee('http://localhost', false);
    expect(seenBy($this))->toBe(['192.0.2.1', true]);
})->with(['no dice nada' => [[]], 'dice HTTP' => [['X-Forwarded-Proto' => 'http']]]);

test('RNF-16: a quien no es el proxy no se le cree', function () {
    config(['app.url' => 'http://localhost']);
    $claims = [
        'X-Real-IP' => '192.0.2.1', 'X-Forwarded-For' => '192.0.2.1', 'Forwarded' => 'for=192.0.2.1;proto=https',
        'X-Forwarded-Proto' => 'https',
    ];

    // Una fuera del rango y otra que solo se le parece.
    foreach (['203.0.113.9', '10.0.1.5'] as $from) {
        expect(seenBy(arriving($this, $from, $claims)))->toBe([$from, false]);
    }
});

test('RNF-16: sin proxy configurado no se cree a ninguno', function (?string $variable) {
    config(['holdby' => configurationWith('holdby', ['TRUSTED_PROXIES' => $variable])]);

    expect(seenBy(arriving($this, PROXY, ['X-Real-IP' => '192.0.2.1', 'X-Forwarded-Proto' => 'https'])))->toBe([PROXY, false]);
})->with(['sin definir' => null, 'vacía' => '', 'solo separadores' => ' , ']);

test('RNF-16: los proxies y la cabecera de la dirección se configuran con variables', function () {
    config(['holdby' => configurationWith('holdby', [
        'TRUSTED_PROXIES' => '172.16.0.0/12, 2001:db8::/32', 'CLIENT_IP_HEADER' => 'X-Visita',
    ])]);

    foreach (['172.16.3.4', '2001:db8::7'] as $proxy) {
        expect(seenBy(arriving($this, $proxy, ['X-Visita' => '192.0.2.1', 'X-Real-IP' => '192.0.2.99'])))->toBe(['192.0.2.1', false]);
    }
    expect(seenBy(arriving($this, PROXY, ['X-Visita' => '192.0.2.1'])))->toBe([PROXY, false]);
});

test('RNF-16: los espacios alrededor del nombre de la cabecera no cuentan', function (string $variable, string $header) {
    config(['holdby.client_ip_header' => configurationWith('holdby', ['CLIENT_IP_HEADER' => $variable])['client_ip_header']]);

    expect(seenBy(arriving($this, PROXY, [$header => '192.0.2.1'])))->toBe(['192.0.2.1', false]);
})->with([[' X-Visita ', 'X-Visita'], [' ', 'X-Real-IP'], ['', 'X-Real-IP']]);

test('RNF-16: del proxy de confianza solo se cree la dirección y el HTTPS', function (string $header, string $value) {
    Route::get('/donde', fn (Request $request): string => url('/entrar').' '.$request->root());

    $page = arriving($this, PROXY, [$header => $value])->get('http://localhost/donde');

    expect($page->getContent())->toBe('http://localhost/entrar http://localhost');
})->with([['X-Forwarded-Host', 'mala.example'], ['X-Forwarded-Port', '99'], ['X-Forwarded-Prefix', '/mal']]);

test('RNF-16: si el proxy no da una dirección que valga, cuenta la del proxy', function (array $headers) {
    expect(seenBy(arriving($this, PROXY, $headers)))->toBe([PROXY, false]);
})->with([
    'sin la cabecera, pero con otra' => [['X-Forwarded-For' => '192.0.2.1']],
    'con un texto' => [['X-Real-IP' => 'inventada']],
    'con una lista' => [['X-Real-IP' => '192.0.2.1, 192.0.2.2']],
]);

test('RNF-05: detrás del proxy, los fallos de una persona no frenan a las demás', function () {
    person();
    foreach (range(1, 30) as $attempt) {
        signIn(arriving($this, PROXY, ['X-Real-IP' => '192.0.2.1']), ['email' => "nadie{$attempt}@norte.example"], PROXY);
    }

    signIn(arriving($this, PROXY, ['X-Real-IP' => '192.0.2.1']), from: PROXY)
        ->assertSessionHasErrors(['login' => 'Demasiados intentos. Vuelve a probar dentro de 60 segundos.']);
    signIn(arriving($this, PROXY, ['X-Real-IP' => '192.0.2.2']), from: PROXY)->assertRedirect('/proyectos');
});

test('RNF-05: inventarse la dirección no salta el límite de intentos', function (string $header, string $value) {
    person();
    foreach (range(1, 5) as $attempt) {
        signIn(arriving($this, PROXY, ['X-Real-IP' => '192.0.2.1']), ['password' => 'mal'], PROXY);
    }

    signIn(arriving($this, PROXY, ['X-Real-IP' => '192.0.2.1', $header => $value]), from: PROXY)
        ->assertSessionHasErrors(['login' => 'Demasiados intentos. Vuelve a probar dentro de 60 segundos.']);
    $this->assertGuest();
})->with([
    ['X-Forwarded-For', '198.51.100.7'],
    ['X-Forwarded-For', '198.51.100.7, 192.0.2.1'],
    ['Forwarded', 'for=198.51.100.7'],
    ['Client-IP', '198.51.100.7'],
]);
