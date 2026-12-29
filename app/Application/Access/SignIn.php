<?php

declare(strict_types=1);

namespace App\Application\Access;

use App\Infrastructure\Access\Person;
use Illuminate\Support\Facades\Auth;
use SensitiveParameter;

/**
 * El paso común a todos los métodos de entrada: busca a la persona por el correo que el método ha
 * verificado y abre su sesión. No crea cuentas (ADR 0013).
 */
final class SignIn
{
    /** @param  string|null  $checkedPassword  La huella que comprobó el método, si comprobó una contraseña. */
    public function handle(string $verifiedEmail, #[SensitiveParameter] ?string $checkedPassword): bool
    {
        $person = Person::findByEmail($verifiedEmail);

        // Sin activar la cuenta no se entra, con ningún método (RF-04).
        if ($person?->activated_at === null) {
            return false;
        }

        // La sesión queda ligada a la huella de esta lectura. Si la contraseña ha cambiado desde que se
        // comprobó, como al recuperar la cuenta, abrirla daría por buena la anterior.
        if ($checkedPassword !== null && $person->password !== $checkedPassword) {
            return false;
        }

        // Cambia el identificador de la sesión, así que uno conocido de antes no sirve.
        Auth::login($person);

        // Sin contraseña, Laravel no anota huella y la primera petición daría por buena la que hubiera
        // entonces. Se anota la de ninguna: en cuanto se le ponga una, la sesión se cierra.
        if ($person->password === null) {
            session()->put('password_hash_'.Auth::getDefaultDriver(), Auth::hashPasswordForCookie(''));
        }

        return true;
    }
}
