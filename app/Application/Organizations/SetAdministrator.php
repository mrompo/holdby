<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\OrganizationAdmins;
use App\Infrastructure\Access\Person;
use Illuminate\Support\Facades\DB;

/** Decide si una persona administra su organización (RF-38). */
final class SetAdministrator
{
    public function __construct(private readonly OrganizationAdmins $admins, private readonly ActivationLinks $links) {}

    /**
     * @throws AccountDeactivated
     * @throws LastAdministrator
     */
    public function handle(Person $actor, int $personId, bool $administers): void
    {
        DB::transaction(function () use ($actor, $personId, $administers): void {
            [, $people] = $this->admins->lock($actor);
            $person = $people->get($personId);

            if ($person->deactivated_at !== null) {
                throw new AccountDeactivated;
            }

            if ($person->is_organization_admin === $administers) {
                return;
            }

            if (! $administers) {
                if (! $people->hasAnotherActivatedAdmin($person)) {
                    throw new LastAdministrator;
                }

                // Pudo guardarse enlaces que dio y entrar como otra persona.
                $this->links->revokeForFormerAdmin($person);
            }

            $person->update(['is_organization_admin' => $administers]);
        });
    }
}
