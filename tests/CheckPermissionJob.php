<?php

namespace Tests;

use App\Domain\Projects\ProjectPermission;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectPermissions;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Un trabajo de la cola que comprueba un permiso. El proceso que los atiende es el mismo para todos. */
final class CheckPermissionJob implements ShouldQueue
{
    use Queueable;

    /** @var list<bool> */
    public static array $answers = [];

    public function __construct(private readonly int $personId, private readonly int $projectId) {}

    public function handle(ProjectPermissions $permissions): void
    {
        self::$answers[] = $permissions->allows(
            Person::query()->findOrFail($this->personId),
            Project::query()->findOrFail($this->projectId),
            ProjectPermission::ApproveBlockers,
        );
    }
}
