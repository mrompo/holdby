<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\HoldByAdmins;
use App\Infrastructure\Access\IssuedLink;
use App\Infrastructure\Access\Person;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/** Quien administra HoldBy da un enlace nuevo a un administrador de una organización. */
final class RegenerateAdminLink
{
    public function __construct(private readonly ActivationLinks $links, private readonly HoldByAdmins $admins) {}

    public function handle(Person $actor, int $organizationId, int $personId): IssuedLink
    {
        return DB::transaction(function () use ($actor, $organizationId, $personId): IssuedLink {
            $giver = $this->admins->lock($actor);
            // La persona de otra organización no existe en esta: 404.
            $person = Person::query()->where('organization_id', $organizationId)->lockForUpdate()->findOrFail($personId);

            if (! $person->is_organization_admin) {
                throw new AuthorizationException('Solo puedes dar enlaces a quien administra una organización.');
            }

            return $this->links->issue($person, $giver);
        });
    }
}
