<?php

// Lo que Livewire publica en la app (ADR 0002 y 0014).

use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

/** @return array<string, string> Las direcciones de Livewire, por su nombre. */
function livewireAddresses(): array
{
    return collect(Route::getRoutes()->getRoutes())->filter(fn (RegisteredRoute $route): bool => str_starts_with($route->uri(), 'livewire'))
        ->mapWithKeys(fn (RegisteredRoute $route): array => [(string) $route->getName() => '/'.$route->uri()])->all();
}

test('RNF-01: de Livewire solo quedan su JavaScript y la dirección que recibe los formularios', function () {
    expect(array_keys(livewireAddresses()))->toEqualCanonicalizing(['livewire.script', 'default-livewire.update']);
});

test('RNF-01: sin cuenta no se envía nada a un formulario de Livewire', function () {
    $this->post(livewireAddresses()['default-livewire.update'], ['components' => []], ['X-Livewire' => '1'])->assertRedirect('/entrar');
    $this->postJson(livewireAddresses()['default-livewire.update'], ['components' => []], ['X-Livewire' => '1'])->assertUnauthorized();
});

test('RNF-04: el JavaScript de Livewire sale de la app y se puede guardar', function () {
    $response = $this->get(livewireAddresses()['livewire.script'])->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('javascript')
        ->and($response->headers->getCookies())->toBe([]);
});

test('RNF-04: solo carga Livewire la página que lo usa, y sin otros servidores', function () {
    // Livewire recuerda en el proceso si ya pintó un componente. La app empieza cada petición de cero; las pruebas, no.
    Livewire::flushState();
    [, $admin] = orgAdmin();
    $project = project($admin, $admin);
    foreach (['/', '/entrar'] as $url) {
        $this->get($url)->assertOk()->assertDontSee('livewire', false);
    }
    $this->actingAs($admin)->get("/proyectos/{$project->id}")->assertOk()->assertDontSee('livewire', false);

    $page = (string) $this->get("/proyectos/{$project->id}/bloqueos/nuevo")->assertOk()->getContent();
    preg_match_all('/<(?:script|link)[^>]+(?:src|href)="([^"]+)"/', $page, $found);
    expect(implode(' ', $found[1]))->toContain('/livewire');
    foreach ($found[1] as $address) {
        expect(parse_url($address, PHP_URL_HOST) ?? 'localhost')->toBe(parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost');
    }
});
