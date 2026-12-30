<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

/**
 * El orden en el que se bloquea en una organización, el mismo en todas las acciones que tocan a más de una
 * persona: la organización, sus personas por identificador y sus enlaces. Con otro orden, dos acciones a la
 * vez se quedarían esperándose.
 */
final class OrganizationPeople
{
    public function lock(int $organizationId): LockedPeople
    {
        // «no key update» y no «update»: apuntar en el registro pide la clave de la organización, y quien
        // lo hace con solo su persona bloqueada no puede quedarse esperando a quien espera esa persona.
        Organization::query()->whereKey($organizationId)->lock('for no key update')->firstOrFail();

        return new LockedPeople(
            Person::query()->where('organization_id', $organizationId)->orderBy('id')->lockForUpdate()->get(),
        );
    }
}
