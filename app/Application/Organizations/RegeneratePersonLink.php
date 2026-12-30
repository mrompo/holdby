<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\IssuedLink;
use App\Infrastructure\Access\OrganizationAdmins;
use App\Infrastructure\Access\Person;
use Illuminate\Support\Facades\DB;

/** Un administrador da un enlace nuevo a una persona de su organización (RF-04). */
final class RegeneratePersonLink
{
    public function __construct(private readonly OrganizationAdmins $admins, private readonly ActivationLinks $links) {}

    /** @throws AccountDeactivated */
    public function handle(Person $actor, int $personId): IssuedLink
    {
        return DB::transaction(function () use ($actor, $personId): IssuedLink {
            [$admin, $people] = $this->admins->lock($actor);
            $person = $people->get($personId);

            if ($person->deactivated_at !== null) {
                throw new AccountDeactivated;
            }

            return $this->links->issue($person, $admin);
        });
    }
}
