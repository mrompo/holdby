<?php

declare(strict_types=1);

namespace App\Http\Organizations;

use Illuminate\Validation\ValidationException;

/** Los rechazos que comparten varias acciones de la ficha de una persona. */
final class PersonRejections
{
    public static function deactivated(string $back): ValidationException
    {
        return OrganizationInput::reject('account', 'account', 'Esta cuenta está desactivada. Vuelve a activarla antes.', $back);
    }

    public static function lastAdministrator(string $bag, string $field, string $back): ValidationException
    {
        return OrganizationInput::reject(
            $bag,
            $field,
            'Es la única persona que administra con la cuenta activada. Antes nombra a otra y espera a que active la suya.',
            $back,
        );
    }
}
