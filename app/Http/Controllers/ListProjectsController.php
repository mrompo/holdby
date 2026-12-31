<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Organizations\OwnOrganization;
use App\Http\Projects\PeopleChoices;
use App\Http\Projects\ProjectForm;
use App\Http\Projects\ProjectInput;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectTeam;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Los proyectos de la organización, con su equipo, y el formulario para crear otro. */
final class ListProjectsController
{
    public function __invoke(Request $request, ProjectTeam $team): View
    {
        $organization = OwnOrganization::actor($request)->organization_id;
        $projects = Project::query()->where('organization_id', $organization)->orderBy('name')->get();

        return view('projects.index', [
            'projects' => $projects,
            'members' => $team->members(array_values($projects->map(fn (Project $project): int => $project->id)->all())),
            'people' => PeopleChoices::in($organization),
            'form' => ProjectInput::old($request) ?? new ProjectForm,
        ]);
    }
}
