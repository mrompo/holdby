<?php

declare(strict_types=1);

namespace App\Application\Access;

use App\Infrastructure\Access\Person;
use Illuminate\Support\Facades\Auth;

/**
 * El paso común a todos los métodos de entrada: busca a la persona por el correo que el método ha
 * verificado y abre su sesión. No crea cuentas (ADR 0013).
 */
final class SignIn
{
    public function handle(string $verifiedEmail): bool
    {
        $person = Person::findByEmail($verifiedEmail);

        if ($person === null) {
            return false;
        }

        // Cambia el identificador de la sesión, así que uno conocido de antes no sirve.
        Auth::login($person);

        return true;
    }
}
