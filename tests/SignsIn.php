<?php

// Ayudas para las pruebas de la entrada.

use App\Infrastructure\Access\Person;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

function person(array $attributes = []): Person
{
    return Person::factory()->create(['name' => 'Leo', 'email' => 'leo@norte.example', ...$attributes]);
}

/** @param array<string, string> $data */
function signIn(TestCase $test, array $data = [], string $from = '192.0.2.1'): TestResponse
{
    return $test->withServerVariables(['REMOTE_ADDR' => $from])->post('/entrar/password', [
        'email' => 'leo@norte.example',
        'password' => 'contraseña-de-prueba',
        ...$data,
    ]);
}
