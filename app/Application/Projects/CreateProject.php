<?php

declare(strict_types=1);

namespace App\Application\Projects;

use App\Application\Organizations\AccountDeactivated;
use App\Application\Organizations\NameTaken;
use App\Domain\Projects\ProjectRole;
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
     * @throws NameTaken
     * @throws NameTooLong
     * @throws RepeatedPerson
     */
    public function handle(Person $actor, string $name, ?int $leaderId, ?int $deputyId, array $memberIds): Project
    {
        try {
            return DB::transaction(function () use ($actor, $name, $leaderId, $deputyId, $memberIds): Project {
                // Toma las filas de las personas: no se asigna a quien se está desactivando.
                [$admin, $people] = $this->admins->lock($actor);

                if ($leaderId === null) {
                    throw new LeaderRequired;
                }

                if (mb_strlen($name) > Project::NAME_MAX_LENGTH) {
                    throw new NameTooLong;
                }

                $project = Project::query()->create(['organization_id' => $admin->organization_id, 'name' => $name]);
                $assignments = [
                    [$leaderId, ProjectRole::Leader],
                    ...($deputyId === null ? [] : [[$deputyId, ProjectRole::Deputy]]),
                    ...array_map(fn (int $id): array => [$id, ProjectRole::Member], array_values(array_unique($memberIds))),
                ];

                foreach ($assignments as [$personId, $role]) {
                    $person = $people->get($personId);

                    if ($person->deactivated_at !== null) {
                        throw new AccountDeactivated;
                    }

                    $this->team->give($project, $person, $role);
                }

                return $project;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw match (true) {
                UniqueIndex::broke($exception, 'projects_name_unique') => new NameTaken,
                UniqueIndex::broke($exception, 'model_has_roles_one_role_per_person') => new RepeatedPerson,
                default => $exception,
            };
        }
    }
}
