<?php

declare(strict_types=1);

namespace App\Http\Projects;

use App\Domain\Projects\ProjectPermission;
use App\Domain\Projects\ProjectRole;
use App\Domain\Projects\Team;
use App\Http\Organizations\OwnOrganization;
use App\Infrastructure\Projects\ProjectMember;
use App\Infrastructure\Projects\ProjectPermissions;
use App\Infrastructure\Projects\ProjectTeam;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** La página de un proyecto tal como está ahora, para quien está en él: al abrirla y al no poder añadir a alguien. */
final class ProjectPage
{
    public function __construct(
        private readonly ProjectAccess $access,
        private readonly ProjectPermissions $permissions,
        private readonly ProjectTeam $team,
        private readonly ProjectWork $work,
    ) {}

    public function view(Request $request, string $project): View
    {
        $found = $this->access->project($request, $project, ProjectPermission::ViewDashboard);
        $members = $this->team->members([$found->id])[$found->id] ?? [];
        $me = OwnOrganization::actor($request);
        $canAdd = $this->permissions->allows($me, $found, ProjectPermission::AddMembers);

        return view('projects.home', [
            'project' => $found,
            'members' => $members,
            'role' => array_find($members, fn (ProjectMember $member): bool => $member->personId === $me->id)?->role,
            'full' => count(array_filter($members, fn (ProjectMember $member): bool => $member->role === ProjectRole::Member)) >= Team::MAX_MEMBERS,
            'maxMembers' => Team::MAX_MEMBERS,
            // Nada, y no una lista vacía, para quien no puede añadir a nadie.
            'choices' => $canAdd ? MemberChoices::for($found, $members) : null,
            ...$this->work->of($me, $found),
        ]);
    }
}
