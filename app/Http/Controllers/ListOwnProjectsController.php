<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Organizations\OwnOrganization;
use App\Infrastructure\Projects\ProjectTeam;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** «Mis proyectos»: aquellos en los que está quien lo pide, con su rol en cada uno (RF-34). */
final class ListOwnProjectsController
{
    public function __invoke(Request $request, ProjectTeam $team): View
    {
        return view('projects', ['projects' => $team->projectsOf(OwnOrganization::actor($request))]);
    }
}
