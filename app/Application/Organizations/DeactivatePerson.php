<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\OrganizationAdmins;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Access\PersonAreas;
use App\Infrastructure\Time\Clock;
use Illuminate\Support\Facades\DB;

/**
 * Desactiva una cuenta: deja de entrar, pierde sus áreas y la administración, y dejan de valer su enlace y
 * los que dio. La persona y su historial se conservan (RF-46).
 */
final class DeactivatePerson
{
    public function __construct(
        private readonly OrganizationAdmins $admins,
        private readonly PersonAreas $areas,
        private readonly ActivationLinks $links,
        private readonly Clock $clock,
    ) {}

    /** @throws LastAdministrator */
    public function handle(Person $actor, int $personId): void
    {
        DB::transaction(function () use ($actor, $personId): void {
            [, $people] = $this->admins->lock($actor);
            $person = $people->get($personId);

            if ($person->deactivated_at !== null) {
                return;
            }

            if ($person->is_organization_admin && ! $people->hasAnotherActivatedAdmin($person)) {
                throw new LastAdministrator;
            }

            $this->areas->set($person, []);
            $this->links->revokeForDeactivated($person);
            // Sin contraseña: al volver a activarla se elige otra.
            $person->update([
                'is_organization_admin' => false,
                'activated_at' => null,
                'password' => null,
                'deactivated_at' => $this->clock->now(),
            ]);
        });
    }
}
