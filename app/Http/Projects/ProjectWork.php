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

/** Lo que se trabaja en un proyecto, para enseñarlo en su página: sus bloqueos por aprobar y sus features. */
final class ProjectWork
{
    public function __construct(private readonly ProjectPermissions $permissions) {}

    /** @return array{pending: Collection<int, Blocker>, features: Collection<int, Feature>, canCreateBlockers: bool, canCreateFeatures: bool} */
    public function of(Person $person, Project $project): array
    {
        return [
            // El que más lleva, el primero.
            'pending' => Blocker::query()
                ->with(['feature', 'creator'])
                ->where('organization_id', $project->organization_id)
                ->where('project_id', $project->id)
                ->where('status', BlockerStatus::PendingApproval)
                ->orderBy('id')
                ->get(),
            'features' => Feature::query()
                ->where('organization_id', $project->organization_id)
                ->where('project_id', $project->id)
                ->orderBy('name')
                ->get(),
            'canCreateBlockers' => $this->permissions->allows($person, $project, ProjectPermission::CreateBlockers),
            'canCreateFeatures' => $this->permissions->allows($person, $project, ProjectPermission::CreateFeatures),
        ];
    }
}
