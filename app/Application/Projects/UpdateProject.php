<?php

declare(strict_types=1);

namespace App\Application\Projects;

use App\Application\Organizations\AccountDeactivated;
use App\Application\Organizations\ChangedMeanwhile;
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

/** Cambia el nombre y el equipo de un proyecto, todo a la vez o nada (RF-01). */
final class UpdateProject
{
    public function __construct(private readonly OrganizationAdmins $admins, private readonly ProjectTeam $team) {}

    /**
     * @param  string  $seenName  El nombre y el equipo que veía quien los cambia.
     * @param  list<int>  $memberIds
     *
     * @throws AccountDeactivated
     * @throws ChangedMeanwhile
     * @throws LeaderRequired
     * @throws NameRequired
     * @throws NameTaken
     * @throws NameTooLong
     * @throws RepeatedPerson
     * @throws TooManyMembers
     */
    public function handle(Person $actor, int $projectId, string $seenName, Team $seenTeam, string $name, ?int $leaderId, ?int $deputyId, array $memberIds): void
    {
        try {
            DB::transaction(function () use ($actor, $projectId, $seenName, $seenTeam, $name, $leaderId, $deputyId, $memberIds): void {
                // Con la organización y sus personas bloqueadas, nadie más cambia el equipo ni desactiva a nadie.
                [$admin, $people] = $this->admins->lock($actor);
                $project = Project::query()->where('organization_id', $admin->organization_id)->findOrFail($projectId);
                $name = (new ProjectName($name))->value;
                $wanted = $seenTeam->changedTo($leaderId ?? throw new LeaderRequired, $deputyId, $memberIds);
                // Antes que nada: la persona de otra organización no existe en esta.
                $chosen = array_map($people->get(...), array_keys($wanted->assignments()));
                $current = $this->team->of($project);

                // Si ya está como se quería, no hay nada que pisar.
                if (($project->name !== $seenName && $project->name !== $name)
                    || (! $current->equals($seenTeam) && ! $current->equals($wanted))) {
                    throw new ChangedMeanwhile;
                }

                foreach ($chosen as $person) {
                    if ($person->deactivated_at !== null) {
                        throw new AccountDeactivated($person->id);
                    }
                }

                $project->update(['name' => $name]);
                $this->team->change($project, $current, $wanted, $people);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw UniqueIndex::broke($exception, 'projects_name_unique') ? new NameTaken : $exception;
        }
    }
}
