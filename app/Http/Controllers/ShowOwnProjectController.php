<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Projects\ProjectPermission;
use App\Domain\Projects\ProjectRole;
use App\Domain\Projects\Team;
use App\Http\Organizations\OwnOrganization;
use App\Http\Projects\MemberChoices;
use App\Http\Projects\ProjectAccess;
use App\Http\Projects\ProjectWork;
use App\Infrastructure\Projects\ProjectMember;
use App\Infrastructure\Projects\ProjectPermissions;
use App\Infrastructure\Projects\ProjectTeam;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** La página de un proyecto, para quien está en él (RF-34). */
final class ShowOwnProjectController
{
    public function __invoke(Request $request, string $project, ProjectAccess $access, ProjectPermissions $permissions, ProjectTeam $team, ProjectWork $work): View
    {
        $found = $access->project($request, $project, ProjectPermission::ViewDashboard);
        $members = $team->members([$found->id])[$found->id] ?? [];
        $me = OwnOrganization::actor($request);
        $canAdd = $permissions->allows($me, $found, ProjectPermission::AddMembers);

        return view('projects.home', [
            'project' => $found,
            'members' => $members,
            'role' => array_find($members, fn (ProjectMember $member): bool => $member->personId === $me->id)?->role,
            'full' => count(array_filter($members, fn (ProjectMember $member): bool => $member->role === ProjectRole::Member)) >= Team::MAX_MEMBERS,
            'maxMembers' => Team::MAX_MEMBERS,
            // Nada, y no una lista vacía, para quien no puede añadir a nadie.
            'choices' => $canAdd ? MemberChoices::for($found, $members) : null,
            ...$work->of($me, $found),
        ]);
    }
}
