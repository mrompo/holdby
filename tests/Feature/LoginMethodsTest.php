<?php

use App\Http\Access\LoginMethod;
use App\Infrastructure\Access\Person;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\View;
use Tests\FakeLoginMethod;

require_once __DIR__.'/../SignsIn.php';

beforeEach(function () {
    $this->app->tag([FakeLoginMethod::class], LoginMethod::class);
    View::addNamespace('tests', base_path('tests/views'));
});

function activate(string ...$methods): void
{
    config(['holdby.login_methods' => $methods]);
}

test('CA-48: solo se ofrecen los métodos activados', function (string $active, string $shown, string $hidden) {
    activate($active);

    $this->get('/entrar')->assertOk()->assertSee($shown, false)->assertDontSee($hidden, false);
})->with([
    ['password', 'action="http://localhost:8000/entrar/password"', 'método de prueba'],
    ['fake', 'método de prueba', 'name="password"'],
]);

test('RF-35: un método sin activar se rechaza', function (string $active, string $inactive) {
    person();
    activate($active);

    $this->post("/entrar/{$inactive}", ['email' => 'leo@norte.example', 'password' => 'contraseña-de-prueba'])
        ->assertNotFound();

    $this->assertGuest();
})->with([['password', 'fake'], ['fake', 'password'], ['password', 'otro']]);

test('CA-49: con cualquier método se llega a la misma cuenta', function () {
    $person = person();
    person(['email' => 'vera@norte.example']);
    activate('password', 'fake');

    signIn($this)->assertRedirect('/proyectos');
    $this->assertAuthenticatedAs($person);
    $this->post('/salir');
    $this->assertGuest();

    $this->post('/entrar/fake', ['email' => 'Leo@Norte.example'])->assertRedirect('/proyectos');
    $this->assertAuthenticatedAs($person);
});

test('CA-50: quien no tiene cuenta no entra con ningún método', function () {
    person();
    activate('password', 'fake');

    $this->post('/entrar/fake', ['email' => 'nadie@norte.example'])->assertRedirect('/entrar')
        ->assertSessionHasErrors([
            'login' => 'No tienes cuenta en HoldBy. Pídesela a quien administra tu organización.',
        ]);
    signIn($this, ['email' => 'nadie@norte.example'])->assertSessionHasErrors('login');

    $this->assertGuest();
    expect(Person::count())->toBe(1);
});

test('RF-35: la app no arranca con un método que no existe', function (string $methods) {
    $result = Process::path(base_path())->env(['LOGIN_METHODS' => $methods])->run(['php', 'artisan', 'about']);

    expect($result->failed())->toBeTrue()
        ->and($result->output().$result->errorOutput())
        ->toContain('LOGIN_METHODS')
        ->toContain('Métodos disponibles: password');
})->with(['sin ninguno' => '', 'solo comas' => ',', 'uno que no existe' => 'otro', 'uno bueno y otro no' => 'password,otro']);
