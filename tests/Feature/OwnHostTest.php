<?php

// Con qué nombre se puede abrir HoldBy (RNF-16): el de su dirección pública.

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config(['app.url' => 'https://holdby.example', 'app.debug' => false]);
    $this->app->detectEnvironment(fn (): string => 'production');
    // En memoria, para no contar lo de la app que se esté usando.
    config(['cache.stores.file' => ['driver' => 'array']]);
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

// Una por una, las de Livewire incluidas: también las que se añadan.
test('RNF-16: ninguna ruta se abre con otro nombre, y todas llevan las protecciones', function () {
    $opened = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        $method = $route->methods()[0];
        $uri = '/'.ltrim((string) preg_replace('/\{\w+\??\}/', '1', $route->uri()), '/');
        openAs('mala.example', $uri, $method)->assertStatus($route->getName() === 'health' ? 503 : 400);

        openAs('holdby.example', $uri, $method)
            ->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy')->assertHeader('Strict-Transport-Security');
        $opened[] = $route->getName();
    }

    expect($opened)->toContain('projects', 'features.show', 'blockers.show', 'livewire.script', 'default-livewire.update');
});

test('RNF-16: con su nombre se abre, con mayúsculas o con puerto', function (string $host) {
    openAs($host, '/entrar')->assertOk();
})->with(['holdby.example', 'HoldBy.example', 'holdby.example:8443']);

// La misma página sale con cualquier petición mal escrita, y no puede decir que la dirección es de otro.
test('RNF-16: una petición mal escrita con el nombre bueno no dice que la dirección sea otra', function () {
    openAs('holdby.example', '/%ff')->assertStatus(400)->assertSee('o la petición no está bien escrita');
});

// La página se abre desde otra dirección y pide sus estilos a la buena: sin permiso, solo se vería un logotipo enorme.
test('RNF-16: la página del nombre ajeno puede pedir sus estilos e iconos a la dirección buena', function (string $url, string $origin) {
    config(['app.url' => $url]);

    openAs('mala.example', '/entrar')->assertStatus(400)
        ->assertSee("href=\"{$origin}/css/holdby.css", false)->assertSee("href=\"{$origin}\"", false);
    $policy = openAs('mala.example', '/entrar')->headers->get('Content-Security-Policy');

    expect($policy)->toMatch("#; style-src 'self' 'nonce-\w+' {$origin};#")->toContain("; img-src 'self' data: {$origin};");
    // Y nada más: ni guiones, ni formularios, ni peticiones.
    expect(substr_count($policy, $origin))->toBe(2);
    // En las demás páginas no hace falta.
    expect(openAs(parse_url($origin, PHP_URL_HOST), '/entrar')->headers->get('Content-Security-Policy'))->not->toContain($origin);
})->with([
    'sin puerto' => ['https://holdby.example', 'https://holdby.example'],
    'con puerto' => ['https://holdby.example:8443', 'https://holdby.example:8443'],
    'con una ruta' => ['http://holdby.example/ruta', 'http://holdby.example'],
]);

test('RNF-16: da igual que la dirección pública lleve mayúsculas en el nombre', function () {
    config(['app.url' => 'https://HoldBy.example']);

    openAs('holdby.example', '/entrar')->assertOk();
});

// Si es el proxy quien cambia el nombre, no se abre ninguna página: quien despliega tiene que poder saberlo.
test('RNF-10: el nombre ajeno queda apuntado, como mucho una vez por minuto', function () {
    $this->freezeTime();
    $log = Log::spy();

    openAs('mala.example', '/entrar');
    openAs('otra.example', '/entrar');
    $this->travel(61)->seconds();
    openAs('mala"><x'.str_repeat('a', 5000), '/entrar');
    openAs('10.0.0.7', '/health');

    $log->shouldHaveReceived('error')->twice();
    $log->shouldHaveReceived('error')->withArgs(fn (string $text, array $data): bool => str_contains($text, 'APP_URL')
        && $data['received'] === 'mala.example' && $data['expected'] === 'holdby.example')->once();
    $log->shouldHaveReceived('error')->withArgs(fn (string $text, array $data): bool => $data['received'] === 'un nombre imposible')->once();
});

// Sin permiso de escritura o con el disco lleno. Apuntarlo siempre dejaría que cualquiera llenara el registro.
test('RNF-10: si no se puede guardar cuándo se apuntó el nombre ajeno, no se apunta y se responde igual', function () {
    $file = tempnam(sys_get_temp_dir(), 'no-es-carpeta');
    config(['cache.stores.file' => ['driver' => 'file', 'path' => $file.'/cache']]);
    $log = Log::spy();

    openAs('mala.example', '/entrar')->assertStatus(400)->assertSee('La dirección no es la de HoldBy');

    $log->shouldNotHaveReceived('error');
    unlink($file);
});

// Quien aloja la app la llama por su dirección interna.
test('RNF-16: la comprobación del sistema responde con cualquier nombre', function (string $host) {
    $response = openAs($host, '/health');

    expect($response->json('version'))->toBe(config('holdby.version'));
})->with(['10.0.0.7:8000', 'comprobador.example']);

test('RNF-16: la comprobación del sistema tampoco escribe el nombre ajeno', function (Closure $open, int $status) {
    $open()->assertStatus($status)->assertDontSee('mala')->assertSee('https://holdby.example/css/holdby.css', false);
})->with([
    'pedida de otra forma' => [fn () => openAs('mala.example', '/health', 'POST'), 405],
    'en mantenimiento' => [function () {
        // En memoria: con el archivo de siempre, la app que se esté usando también entraría en mantenimiento.
        config(['app.maintenance' => ['driver' => 'cache', 'store' => 'array']]);
        Artisan::call('down');

        return openAs('mala.example', '/health');
    }, 503],
]);

test('RNF-16: al desarrollar vale cualquier nombre', function () {
    $this->app->detectEnvironment(fn (): string => 'local');

    openAs('127.0.0.1:8000', '/entrar')->assertOk();
});
