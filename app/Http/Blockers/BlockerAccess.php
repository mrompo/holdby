<?php

declare(strict_types=1);

namespace App\Http\Blockers;

use App\Domain\Blockers\BlockerAction;
use App\Domain\Projects\ProjectPermission;
use App\Http\Organizations\OwnOrganization;
use App\Http\Projects\ProjectAccess;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Projects\ProjectPermissions;
use Illuminate\Http\Request;

/** El bloqueo de una dirección, si quien lo pide puede. El de otra organización no existe: 404. Sin permiso, 403. */
final class BlockerAccess
{
    public function __construct(private readonly ProjectAccess $projects, private readonly ProjectPermissions $permissions) {}

    public function toSee(Request $request, string $id): Blocker
    {
        $blocker = $this->own($request, $id);
        $this->projects->project($request, (string) $blocker->project_id, ProjectPermission::ViewDashboard);

        return $blocker;
    }

    /** Si puede hacerle eso por quién es. Si está en un estado en el que se hace es otra pregunta. */
    public function toDo(BlockerAction $action, Request $request, string $id): Blocker
    {
        $blocker = $this->own($request, $id);
        $this->projects->project($request, (string) $blocker->project_id, self::needs($action, OwnOrganization::actor($request), $blocker));

        return $blocker;
    }

    /** Si se le ofrece ahora. */
    public function offers(BlockerAction $action, Person $person, Blocker $blocker): bool
    {
        return in_array($blocker->status, $action->origins(), true)
            && $this->permissions->allows($person, $blocker->project, self::needs($action, $person, $blocker));
    }

    private function own(Request $request, string $id): Blocker
    {
        return Blocker::query()->where('organization_id', OwnOrganization::actor($request)->organization_id)->findOrFail($id);
    }

    private static function needs(BlockerAction $action, Person $person, Blocker $blocker): ProjectPermission
    {
        return $action->requires(byCreator: $blocker->created_by_id === $person->id);
    }
}
