<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use App\Infrastructure\Access\OrganizationAdmins;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Access\PersonAreas;
use Illuminate\Support\Facades\DB;

final class SetPersonAreas
{
    public function __construct(private readonly OrganizationAdmins $admins, private readonly PersonAreas $areas) {}

    /**
     * @param  list<int>  $seenAreaIds  Las que veía quien las cambia.
     * @param  list<int>  $areaIds
     *
     * @throws AccountDeactivated
     * @throws ChangedMeanwhile
     */
    public function handle(Person $actor, int $personId, array $seenAreaIds, array $areaIds): void
    {
        DB::transaction(function () use ($actor, $personId, $seenAreaIds, $areaIds): void {
            [, $people] = $this->admins->lock($actor);
            $person = $people->get($personId);

            if ($person->deactivated_at !== null) {
                throw new AccountDeactivated;
            }

            $current = $this->areas->of($person);
            sort($seenAreaIds);
            sort($areaIds);

            if ($current !== $seenAreaIds && $current !== $areaIds) {
                throw new ChangedMeanwhile;
            }

            $this->areas->set($person, $areaIds);
        });
    }
}
