<?php

use App\Infrastructure\Access\LoginAttempts;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

require_once __DIR__.'/../SignsIn.php';

beforeEach(function () {
    $this->freezeTime();
    person();
});

function fail(TestCase $test, int $times, ?string $email = null, string $from = '192.0.2.1'): void
{
    foreach (range(1, $times) as $attempt) {
        signIn($test, ['email' => $email ?? "nadie{$attempt}@norte.example", 'password' => 'mal'], $from)
            ->assertSessionHasErrors(['login' => 'No hemos podido entrar. Revisa el correo y la contraseña.']);
    }
}

function waitMessage(int $seconds): array
{
    return ['login' => "Demasiados intentos. Vuelve a probar dentro de {$seconds} segundos."];
}

test('CA-40: tras cinco fallos hay que esperar', function () {
    fail($this, 5, 'leo@norte.example');
    $this->travel(20)->seconds();

    signIn($this)->assertSessionHasErrors(waitMessage(40));

    $this->assertGuest();
});

test('RNF-05: pasada la espera se puede entrar', function () {
    fail($this, 5, 'leo@norte.example');
    // Insistir durante la espera no la alarga.
    $this->travel(30)->seconds();
    signIn($this)->assertSessionHasErrors('login');

    $this->travel(30)->seconds();
    signIn($this)->assertRedirect('/proyectos');

    $this->assertAuthenticated();
});

test('RNF-05: los fallos con un correo no frenan a otro', function () {
    $other = person(['email' => 'vera@norte.example']);
    fail($this, 5, 'leo@norte.example');

    signIn($this, ['email' => 'vera@norte.example'])->assertRedirect('/proyectos');

    $this->assertAuthenticatedAs($other);
});

test('RNF-05: cambiar las mayúsculas del correo no da más intentos', function () {
    fail($this, 5, ' LEO@norte.example ');

    signIn($this)->assertSessionHasErrors(waitMessage(60));
});

test('RNF-05: desde otra dirección se puede entrar aunque el correo tenga fallos', function () {
    fail($this, 5, 'leo@norte.example');

    signIn($this, from: '192.0.2.2')->assertRedirect('/proyectos');
});

test('CA-69: muchos correos desde la misma dirección también se frenan', function () {
    fail($this, 30);

    signIn($this)->assertSessionHasErrors(waitMessage(60));
    $this->assertGuest();

    signIn($this, from: '192.0.2.2')->assertRedirect('/proyectos');
});

test('RNF-05: cambiar de dirección dentro de la misma red IPv6 no da más intentos', function () {
    foreach (range(1, 5) as $attempt) {
        fail($this, 1, 'leo@norte.example', "2001:db8:1:2::{$attempt}");
    }
    signIn($this, from: '2001:db8:1:2:9::9')->assertSessionHasErrors(waitMessage(60));

    // Desde la red de al lado sí se puede.
    signIn($this, from: '2001:db8:1:3::1')->assertRedirect('/proyectos');
});

test('RNF-05: muchos correos desde la misma red IPv6 también se frenan', function () {
    foreach (range(1, 30) as $attempt) {
        fail($this, 1, "nadie{$attempt}@norte.example", "2001:db8:1:2::{$attempt}");
    }

    signIn($this, from: '2001:db8:1:2:9::9')->assertSessionHasErrors(waitMessage(60));
});

test('RNF-05: entrar bien no cuenta como intento fallido', function () {
    // Más que los 30 de la dirección: si alguno contara, los últimos se frenarían.
    foreach (range(1, 31) as $attempt) {
        signIn($this)->assertRedirect('/proyectos');
        $this->post('/salir');
    }

    fail($this, 5, 'leo@norte.example');
});

test('RNF-05: insistir durante la espera no gasta los intentos de los demás', function () {
    person(['email' => 'vera@norte.example']);
    fail($this, 5, 'leo@norte.example');
    foreach (range(1, 30) as $attempt) {
        signIn($this)->assertSessionHasErrors('login');
    }

    signIn($this, ['email' => 'vera@norte.example'])->assertRedirect('/proyectos');
});

// A los 60 segundos justos la ventana acaba de caducar, y a los 61 ya no queda nada de ella.
test('RNF-05: un intento de una ventana caducada no se descuenta de la siguiente', function (int $seconds) {
    // La comprobación de la contraseña buena termina cuando su minuto ya ha pasado.
    $late = true;
    // Lo demás de Hash sigue siendo lo de verdad.
    $hash = Mockery::mock(Hash::getFacadeRoot());
    Hash::swap($hash);
    $hash->shouldReceive('check')->andReturnUsing(function () use (&$late, $seconds): bool {
        if ($late) {
            $late = false;
            $this->travel($seconds)->seconds();

            return true;
        }

        return false;
    });

    signIn($this)->assertRedirect('/proyectos');
    $this->post('/salir');

    expect(RateLimiter::attempts('login-ip:192.0.2.1'))->toBeGreaterThanOrEqual(0);
    fail($this, 5, 'leo@norte.example');
    signIn($this)->assertSessionHasErrors(waitMessage(60));
    fail($this, 25);
    signIn($this, ['email' => 'otra@norte.example'])->assertSessionHasErrors(waitMessage(60));
})->with([60, 61]);

test('RNF-05: una entrada buena lenta no descuenta un fallo de la ventana siguiente', function () {
    // Mientras se comprueba la contraseña buena pasa su minuto y otra petición abre el siguiente con un fallo.
    $late = true;
    $hash = Mockery::mock(Hash::getFacadeRoot());
    Hash::swap($hash);
    $hash->shouldReceive('check')->andReturnUsing(function () use (&$late): bool {
        if ($late) {
            $late = false;
            $this->travel(61)->seconds();
            signIn($this, ['password' => 'mal']);

            return true;
        }

        return false;
    });

    signIn($this);

    expect(RateLimiter::attempts('login-ip:192.0.2.1'))->toBe(1);
});

test('RNF-05: devolver un intento no baja el contador de cero', function () {
    $attempt = LoginAttempts::reserve(['prueba' => 5]);
    // La caché ha perdido el contador y la ventana sigue abierta.
    RateLimiter::resetAttempts('prueba');

    $attempt->release();

    expect(RateLimiter::attempts('prueba'))->toBe(0);
});

test('RNF-05: si la ventana caduca mientras se devuelve un intento, no da uno de más', function () {
    $attempt = LoginAttempts::reserve(['prueba' => 5]);
    $this->travel(59)->seconds();
    // El minuto se acaba justo después de mirar el contador y antes de restarle.
    Event::listen(CacheHit::class, function (CacheHit $event): void {
        if ($event->key === 'prueba') {
            $this->travel(1)->seconds();
        }
    });

    $attempt->release();
    Event::forget(CacheHit::class);

    expect(RateLimiter::attempts('prueba'))->toBe(0);
});

test('RNF-05: la espera que se dice es la que hay que esperar, también tras haber entrado', function () {
    signIn($this)->assertRedirect('/proyectos');
    $this->post('/salir');
    $this->travel(50)->seconds();
    fail($this, 5, 'leo@norte.example');
    signIn($this)->assertSessionHasErrors(waitMessage(10));

    $this->travel(10)->seconds();

    signIn($this)->assertRedirect('/proyectos');
});

test('RNF-05: los intentos caducados se borran solos y los vigentes siguen contando', function () {
    config(['cache.default' => 'database']);
    $this->travelTo('2026-12-29 09:58:00');
    fail($this, 5, 'nadie@norte.example');
    $expired = DB::table('cache')->pluck('key');
    expect($expired)->not->toBeEmpty();

    // A la hora en punto toca limpiar.
    $this->travelTo('2026-12-29 10:00:00');
    fail($this, 5, 'leo@norte.example', '192.0.2.2');
    Cache::forever('para-siempre', 1);

    $this->artisan('schedule:run')->assertSuccessful();

    expect(DB::table('cache')->whereIn('key', $expired)->count())->toBe(0)
        ->and(Cache::get('para-siempre'))->toBe(1);
    signIn($this, from: '192.0.2.2')->assertSessionHasErrors(waitMessage(60));
});
