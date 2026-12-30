<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\IssuedLink;
use App\Infrastructure\Access\OrganizationAdmins;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Time\Clock;
use Illuminate\Support\Facades\DB;

/** Vuelve a activar una cuenta desactivada: queda «Sin activar» hasta que use el enlace (RF-46). */
final class ReactivatePerson
{
    public function __construct(
        private readonly OrganizationAdmins $admins,
        private readonly ActivationLinks $links,
        private readonly Clock $clock,
    ) {}

    /** @throws AccountNotDeactivated */
    public function handle(Person $actor, int $personId): IssuedLink
    {
        return DB::transaction(function () use ($actor, $personId): IssuedLink {
            [$admin, $people] = $this->admins->lock($actor);
            $person = $people->get($personId);

            if ($person->deactivated_at === null) {
                throw new AccountNotDeactivated;
            }

            $person->update(['deactivated_at' => null, 'reactivated_at' => $this->clock->now()]);

            return $this->links->issue($person, $admin);
        });
    }
}
