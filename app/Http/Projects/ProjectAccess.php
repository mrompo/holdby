<?php

declare(strict_types=1);

namespace App\Http\Projects;

use App\Domain\Projects\ProjectPermission;
use App\Http\Organizations\OwnOrganization;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectPermissions;
use Illuminate\Http\Request;

/** El proyecto de una dirección, si quien lo pide tiene ese permiso en él (RNF-02). */
final class ProjectAccess
{
    public function __construct(private readonly ProjectPermissions $permissions) {}

    /** El de otra organización no existe: 404. En el de la propia, sin el permiso, 403. */
    public function project(Request $request, string $id, ProjectPermission $permission): Project
    {
        $project = OwnOrganization::project($request, $id);
        abort_unless($this->permissions->allows(OwnOrganization::actor($request), $project, $permission), 403);

        return $project;
    }
}
