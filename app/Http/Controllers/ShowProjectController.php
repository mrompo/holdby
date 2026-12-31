<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Organizations\OwnOrganization;
use App\Http\Projects\PeopleChoices;
use App\Http\Projects\ProjectForm;
use App\Http\Projects\ProjectInput;
use App\Infrastructure\Projects\ProjectTeam;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** El formulario con el que quien administra cambia un proyecto. */
final class ShowProjectController
{
    public function __invoke(Request $request, string $project, ProjectTeam $team): View
    {
        $found = OwnOrganization::project($request, $project);
        $now = ProjectForm::of($found, $team->of($found));

        return view('projects.show', [
            'project' => $found,
            'people' => PeopleChoices::in($found->organization_id),
            'form' => ProjectInput::old($request) ?? $now,
            // Tras un error se sigue comparando con lo que se veía, no con lo que haya ahora.
            'seen' => ProjectInput::old($request, 'current_') ?? $now,
            'changed' => null,
        ]);
    }
}
