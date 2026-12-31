<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Illuminate\Auth\Access\AuthorizationException;

/**
 * El orden en el que se bloquea en una organización, el mismo en todas las acciones que tocan a más de una
 * persona: la organización, sus personas por identificador y sus enlaces. Con otro orden, dos acciones a la
 * vez se quedarían esperándose.
 */
final class OrganizationPeople
{
    public const string FORBIDDEN = 'No tienes permiso para hacer esto.';

    /**
     * Bloquea a las personas de la organización de quien pide algo, hasta que acabe la transacción.
     *
     * $actor es la cuenta tal como se autenticó la petición. Si su contraseña ha cambiado desde entonces,
     * como al recuperarla, lo que se pidió con la anterior no se aplica. Qué puede hacer se mira después.
     *
     * @return array{Person, LockedPeople} Quien lo pide, ya bloqueado, y las personas de su organización.
     *
     * @throws AuthorizationException
     */
    public function lockFor(Person $actor): array
    {
        $people = $actor->organization_id === null ? null : $this->lock($actor->organization_id);
        $locked = $people?->find($actor->id);

        if ($people === null || $locked === null || $locked->password !== $actor->password) {
            throw new AuthorizationException(self::FORBIDDEN);
        }

        return [$locked, $people];
    }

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
