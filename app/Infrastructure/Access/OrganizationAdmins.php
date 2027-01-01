<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Illuminate\Auth\Access\AuthorizationException;

final class OrganizationAdmins
{
    public function __construct(private readonly OrganizationPeople $people) {}

    /**
     * Comprueba que sigue administrando su organización y bloquea hasta que acabe la transacción: quien
     * pierda el permiso a la vez no llega a hacer el cambio.
     *
     * @return array{Person, LockedPeople} Quien administra, ya bloqueado, y las personas de su organización.
     */
    public function lock(Person $actor): array
    {
        [$admin, $people] = $this->people->lockFor($actor);

        if (! $admin->is_organization_admin) {
            throw new AuthorizationException(OrganizationPeople::FORBIDDEN);
        }

        return [$admin, $people];
    }
}
