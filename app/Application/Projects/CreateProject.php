<?php

declare(strict_types=1);

namespace App\Application\Projects;

use App\Application\Organizations\AccountDeactivated;
use App\Application\Organizations\NameTaken;
use App\Domain\Projects\RepeatedPerson;
use App\Domain\Projects\Team;
use App\Domain\Projects\TooManyMembers;
use App\Infrastructure\Access\OrganizationAdmins;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Database\UniqueIndex;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectTeam;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Crea un proyecto con su líder, su suplente y sus miembros, todo a la vez o nada (RF-01, RF-02). */
final class CreateProject
{
    public function __construct(private readonly OrganizationAdmins $admins, private readonly ProjectTeam $team) {}

    /**
     * @param  list<int>  $memberIds
     *
     * @throws AccountDeactivated
     * @throws LeaderRequired
     * @throws NameRequired
     * @throws NameTaken
     * @throws NameTooLong
     * @throws RepeatedPerson
     * @throws TooManyMembers
     */
    public function handle(Person $actor, string $name, ?int $leaderId, ?int $deputyId, array $memberIds): Project
    {
        try {
            return DB::transaction(function () use ($actor, $name, $leaderId, $deputyId, $memberIds): Project {
                // Toma las filas de las personas: no se asigna a quien se está desactivando.
                [$admin, $people] = $this->admins->lock($actor);
                $team = new Team($leaderId ?? throw new LeaderRequired, $deputyId, $memberIds);
                $project = Project::query()->create([
                    'organization_id' => $admin->organization_id,
                    'name' => (new ProjectName($name))->value,
                ]);

                foreach ($team->assignments() as $personId => $role) {
                    $person = $people->get($personId);

                    if ($person->deactivated_at !== null) {
                        throw new AccountDeactivated($personId);
                    }

                    $this->team->give($project, $person, $role);
                }

                return $project;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw UniqueIndex::broke($exception, 'projects_name_unique') ? new NameTaken : $exception;
        }
    }
}
