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
     * $actor es la cuenta tal como se autenticó la petición. Si su contraseña ha cambiado desde entonces,
     * como al recuperarla, lo que se pidió con la anterior tampoco se aplica.
     *
     * @return array{Person, LockedPeople} Quien administra, ya bloqueado, y las personas de su organización.
     */
    public function lock(Person $actor): array
    {
        $people = $actor->organization_id === null ? null : $this->people->lock($actor->organization_id);
        $admin = $people?->find($actor->id);

        if ($people === null || $admin === null || ! $admin->is_organization_admin || $admin->password !== $actor->password) {
            throw new AuthorizationException('No tienes permiso para hacer esto.');
        }

        return [$admin, $people];
    }
}
