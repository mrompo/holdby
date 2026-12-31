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

    /** Si puede corregirlo por quién es. Si está en un estado que se corrige es otra pregunta. */
    public function toCorrect(Request $request, string $id): Blocker
    {
        $blocker = $this->own($request, $id);
        $this->projects->project($request, (string) $blocker->project_id, self::toCorrectNeeds(OwnOrganization::actor($request), $blocker));

        return $blocker;
    }

    /** Si se le ofrece corregirlo ahora. */
    public function canCorrect(Person $person, Blocker $blocker): bool
    {
        return in_array($blocker->status, BlockerAction::Correct->origins(), true)
            && $this->permissions->allows($person, $blocker->project, self::toCorrectNeeds($person, $blocker));
    }

    private function own(Request $request, string $id): Blocker
    {
        return Blocker::query()->where('organization_id', OwnOrganization::actor($request)->organization_id)->findOrFail($id);
    }

    private static function toCorrectNeeds(Person $person, Blocker $blocker): ProjectPermission
    {
        return BlockerAction::Correct->requires(byCreator: $blocker->created_by_id === $person->id);
    }
}
