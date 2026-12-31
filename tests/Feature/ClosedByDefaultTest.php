<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;

test('RNF-01: solo son públicas las páginas de la lista', function () {
    // La entrada son dos rutas, la página y el envío del formulario; la activación, tres: la página, abrir el enlace y elegir la contraseña.
    $public = ['home', 'login', 'login.submit', 'activation', 'activation.open', 'activation.submit', 'health', 'catalogue', 'livewire.script'];
    // Una página nueva, sin decir nada sobre quién la puede abrir.
    Route::middleware('web')->get('/pagina-nueva', fn () => 'Datos')->name('new');

    $routes = collect(Route::getRoutes()->getRoutes());
    $open = $routes->filter(function (RegisteredRoute $route): bool {
        // Un número, para que valga también donde solo se admiten números.
        $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
        $response = $this->call($route->methods()[0], $uri);

        // Que acabe en la entrada no basta: «salir» también redirige allí. La tiene que parar la puerta.
        // Un archivo no trae la excepción: no la ha habido.
        return ! ($response->exception ?? null) instanceof AuthenticationException;
    });

    expect($routes->map->getName())->toContain('new', 'logout', 'projects', 'organizations')
        ->and($open->map->getName()->values()->all())->toEqualCanonicalizing($public);
});

test('RNF-01: las páginas de la lista se abren sin cuenta', function (string $uri) {
    $this->get($uri)->assertStatus($uri === '/health' ? 503 : 200);
})->with(['/', '/entrar', '/activar', '/health', '/componentes']);
