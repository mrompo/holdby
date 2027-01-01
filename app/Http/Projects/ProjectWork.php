<?php

declare(strict_types=1);

namespace App\Http\Projects;

use App\Domain\Blockers\BlockerStatus;
use App\Domain\Projects\ProjectPermission;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Features\Feature;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectPermissions;
use Illuminate\Database\Eloquent\Collection;

/** Lo que se trabaja en un proyecto, para enseñarlo en su página: sus bloqueos y sus features. */
final class ProjectWork
{
    public function __construct(private readonly ProjectPermissions $permissions) {}

    /** @return array{pending: Collection<int, Blocker>, others: list<Blocker>, features: Collection<int, Feature>, canCreateBlockers: bool, canCreateFeatures: bool} */
    public function of(Person $person, Project $project): array
    {
        // El que más lleva, el primero.
        [$pending, $others] = Blocker::query()
            ->with(['feature', 'creator', 'area', 'assignee'])
            ->where('organization_id', $project->organization_id)
            ->where('project_id', $project->id)
            ->orderBy('id')
            ->get()
            ->partition(fn (Blocker $blocker): bool => $blocker->status === BlockerStatus::PendingApproval);

        return [
            'pending' => $pending,
            'others' => array_values($others->sortBy([
                fn (Blocker $one, Blocker $other): int => self::turn($one) <=> self::turn($other),
                fn (Blocker $one, Blocker $other): int => $one->deadline <=> $other->deadline,
            ])->all()),
            'features' => Feature::query()
                ->where('organization_id', $project->organization_id)
                ->where('project_id', $project->id)
                ->orderBy('name')
                ->get(),
            'canCreateBlockers' => $this->permissions->allows($person, $project, ProjectPermission::CreateBlockers),
            'canCreateFeatures' => $this->permissions->allows($person, $project, ProjectPermission::CreateFeatures),
        ];
    }

    /** Primero lo que tiene que corregir el equipo, después lo que espera a alguien y al final lo terminado. */
    private static function turn(Blocker $blocker): int
    {
        return match ($blocker->status) {
            BlockerStatus::PendingApproval, BlockerStatus::Returned, BlockerStatus::Objected, BlockerStatus::PendingReview => 1,
            BlockerStatus::Waiting, BlockerStatus::Unresolved => 2,
            BlockerStatus::Resolved, BlockerStatus::Discarded, BlockerStatus::Cancelled => 3,
        };
    }
}
