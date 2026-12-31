<?php

declare(strict_types=1);

namespace App\Http\Organizations;

use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/** Los rechazos que comparten varias acciones de la ficha de una persona. */
final class PersonRejections
{
    public static function deactivated(string $back): ValidationException
    {
        return OrganizationInput::reject('account', 'account', 'Esta cuenta está desactivada. Vuelve a activarla antes.', $back);
    }

    /** @param list<string> $projects */
    public static function leadsProjects(array $projects, string $back): ValidationException
    {
        $names = Arr::join(array_map(fn (string $name): string => "«{$name}»", $projects), ', ', ' y ');

        return OrganizationInput::reject(
            'account',
            'account',
            "Lidera {$names}. Elige antes a otra persona para ".(count($projects) === 1 ? 'liderarlo.' : 'liderar cada uno.'),
            $back,
        );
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
