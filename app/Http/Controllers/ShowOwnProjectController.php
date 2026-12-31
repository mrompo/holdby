<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Projects\ProjectPermission;
use App\Http\Organizations\OwnOrganization;
use App\Http\Projects\ProjectAccess;
use App\Http\Projects\ProjectWork;
use App\Infrastructure\Projects\ProjectMember;
use App\Infrastructure\Projects\ProjectTeam;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** La página de un proyecto, para quien está en él (RF-34). */
final class ShowOwnProjectController
{
    public function __invoke(Request $request, string $project, ProjectAccess $access, ProjectTeam $team, ProjectWork $work): View
    {
        $found = $access->project($request, $project, ProjectPermission::ViewDashboard);
        $members = $team->members([$found->id])[$found->id] ?? [];
        $me = OwnOrganization::actor($request)->id;

        return view('projects.home', [
            'project' => $found,
            'members' => $members,
            'role' => array_find($members, fn (ProjectMember $member): bool => $member->personId === $me)?->role,
            ...$work->of(OwnOrganization::actor($request), $found),
        ]);
    }
}
