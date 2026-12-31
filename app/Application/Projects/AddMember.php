<?php

declare(strict_types=1);

namespace App\Application\Projects;

use App\Domain\Projects\ProjectPermission;
use App\Domain\Projects\ProjectRole;
use App\Domain\Projects\RepeatedPerson;
use App\Domain\Projects\TooManyMembers;
use App\Infrastructure\Access\OrganizationPeople;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectPermissions;
use App\Infrastructure\Projects\ProjectTeam;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/** Añade a una persona a un proyecto, siempre como miembro (RF-01). */
final class AddMember
{
    public function __construct(
        private readonly OrganizationPeople $people,
        private readonly ProjectPermissions $permissions,
        private readonly ProjectTeam $team,
    ) {}

    /**
     * @return Person A quien se ha añadido.
     *
     * @throws AuthorizationException
     * @throws CannotBeAdded
     * @throws RepeatedPerson
     * @throws TooManyMembers
     */
    public function handle(Person $actor, int $projectId, int $personId): Person
    {
        return DB::transaction(function () use ($actor, $projectId, $personId): Person {
            // Con la organización y sus personas bloqueadas, nadie más cambia el equipo ni desactiva a nadie.
            [$actor, $people] = $this->people->lockFor($actor);
            $project = Project::query()->where('organization_id', $actor->organization_id)->findOrFail($projectId);

            if (! $this->permissions->allows($actor, $project, ProjectPermission::AddMembers)) {
                throw new AuthorizationException(OrganizationPeople::FORBIDDEN);
            }

            $person = $people->get($personId);
            // Rechaza a quien ya está y a quien no cabe.
            $this->team->of($project)->withMember($person->id);

            if ($person->activated_at === null) {
                throw new CannotBeAdded;
            }

            $this->team->give($project, $person, ProjectRole::Member);

            return $person;
        });
    }
}
