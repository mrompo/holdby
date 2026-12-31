<?php

// Las páginas de error (RNF-10). La imagen de producción se comprueba en scripts/test-image.sh.

use Illuminate\Database\Eloquent\Model;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

require_once __DIR__.'/../SignsIn.php';

beforeEach(function () {
    config(['app.debug' => false]);
    $this->freezeTime();
});

function assertErrorPage(TestResponse $response, int $status, string $title, string $advice): void
{
    $response->assertStatus($status)
        ->assertSee('<html lang="es"', false)
        ->assertSee("<title>{$title} · HoldBy</title>", false)
        ->assertSee('role="img" aria-label="HoldBy"', false)
        ->assertSee('role="alert"', false)
        ->assertSee($advice)
        ->assertDontSee('detalle-interno');
}

test('RNF-10: los errores se explican en español y con la marca', function (int $status, string $title, string $advice, Closure $open) {
    assertErrorPage($open($this), $status, $title, $advice);
})->with([
    'no existe' => [404, 'No encontramos esta página', 'Comprueba que está bien escrita.', fn ($test) => $test->get('/no-existe')],
    'sin permiso' => [403, 'Sin permiso', 'Tu cuenta no puede ver esta página ni hacer esto.', function ($test) {
        Route::get('/prohibida', fn () => abort(403, 'detalle-interno'));

        return $test->get('/prohibida');
    }],
    'sesión caducada' => [419, 'La página ha caducado', 'Ve a la entrada y vuelve a intentarlo.', function ($test) {
        Route::get('/caducada', fn () => abort(419, 'detalle-interno'));

        return $test->get('/caducada');
    }],
    'no se abre así' => [405, 'Esta dirección no se abre así', 'Ve a la portada y vuelve a intentarlo desde allí.', fn ($test) => $test->get('/salir')],
    'demasiadas peticiones' => [429, 'Demasiados intentos', 'Espera un poco y vuelve a intentarlo.', function ($test) {
        Route::middleware('throttle:1,1')->get('/limitada', fn () => 'Bien');
        $test->get('/limitada')->assertOk();

        return $test->get('/limitada');
    }],
    'fallo interno' => [500, 'Algo ha fallado', 'Vuelve a intentarlo en unos minutos.', function ($test) {
        Route::get('/rota', fn () => throw new RuntimeException('detalle-interno'));

        return $test->get('/rota');
    }],
    'en mantenimiento' => [503, 'HoldBy no está disponible', 'Vuelve a intentarlo en unos minutos.', function ($test) {
        Route::get('/parada', fn () => abort(503, 'detalle-interno'));

        return $test->get('/parada');
    }],
]);

test('RNF-10: un fallo se explica aunque no haya base de datos ni sesión', function (int $status, string $title, string $advice) {
    Route::get('/rota', fn () => abort($status, 'detalle-interno'));

    $database = app('db');

    foreach (['db', 'session', 'auth', 'cache'] as $service) {
        app()->bind($service, fn () => throw new RuntimeException("La página ha usado «{$service}»"));
    }
    // Laravel la prepara siempre para las redirecciones: lo que no puede es usarse.
    app()->instance('session.store', Mockery::mock(Store::class));
    Facade::clearResolvedInstances();
    // Los modelos guardan la suya aparte.
    Model::unsetConnectionResolver();

    $response = $this->get('/rota');

    // Al terminar, Laravel deshace con ella lo que haya escrito la prueba.
    app()->instance('db', $database);
    Model::setConnectionResolver($database);
    assertErrorPage($response, $status, $title, $advice);
})->with([[500, 'Algo ha fallado', 'Vuelve a intentarlo en unos minutos.'], [503, 'HoldBy no está disponible', 'Vuelve a intentarlo en unos minutos.']]);

test('RNF-10: lo de otra organización y lo que no existe se ven igual', function () {
    [, $admin] = orgAdmin();
    [, $foreign] = orgAdmin('Tienda Sur');
    $this->actingAs($admin);

    $page = $this->get("/personas/{$foreign->id}");

    assertErrorPage($page, 404, 'No encontramos esta página', 'Comprueba que está bien escrita.');
    expect($page->getContent())->toBe($this->get('/personas/999999999')->getContent())
        ->toBe($this->get('/no-existe')->getContent());
});

// En mantenimiento la portada responde lo mismo.
test('RNF-10: solo la página de mantenimiento no ofrece ir a la portada', function (int $status, bool $isOffered) {
    Route::get('/rota', fn () => abort($status));
    $link = 'href="'.route('home').'"';

    $page = $this->get('/rota')->assertStatus($status);

    $isOffered ? $page->assertSee($link, false) : $page->assertDontSee($link, false);
})->with([[404, true], [405, true], [429, true], [500, true], [503, false]]);
