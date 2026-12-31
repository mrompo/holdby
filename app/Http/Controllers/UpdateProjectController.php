<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\AccountDeactivated;
use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Organizations\NameTaken;
use App\Application\Projects\UpdateProject;
use App\Domain\Projects\RepeatedPerson;
use App\Http\Organizations\OrganizationInput;
use App\Http\Organizations\OwnOrganization;
use App\Http\Projects\PeopleChoices;
use App\Http\Projects\ProjectForm;
use App\Http\Projects\ProjectInput;
use App\Http\Projects\ProjectRejections;
use App\Infrastructure\Projects\ProjectTeam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class UpdateProjectController
{
    public function __invoke(Request $request, string $project, UpdateProject $update, ProjectTeam $team): RedirectResponse|Response
    {
        // Antes de validar: el proyecto de otra organización no existe, se envíe lo que se envíe.
        $id = OwnOrganization::project($request, $project)->id;
        $back = route('projects.manage.show', $id);
        $form = ProjectInput::read($request, $back);
        $seenName = OrganizationInput::seen($request, 'current_name', ProjectInput::BAG, 'name', $back);
        $seenTeam = ProjectInput::seenTeam($request, $back);

        try {
            $update->handle(OwnOrganization::actor($request), $id, $seenName, $seenTeam, $form->name, $form->leaderId, $form->deputyId, $form->memberIds);
        } catch (ChangedMeanwhile) {
            $found = OwnOrganization::project($request, $project);
            $now = ProjectForm::of($found, $team->of($found));
            $people = PeopleChoices::in($found->organization_id);
            $seen = new ProjectForm($seenName, $seenTeam->leaderId, $seenTeam->deputyId, $seenTeam->memberIds);

            return response()->view('projects.show', [
                'project' => $found,
                'people' => $people,
                'form' => $form->onTopOf($seen, $now)->onlyWith(array_keys($people), $now),
                'seen' => $now,
                'changed' => $team->members([$id])[$id] ?? [],
            ], 409);
        } catch (NameTaken) {
            throw ProjectRejections::nameTaken($back);
        } catch (RepeatedPerson) {
            throw ProjectRejections::repeated($form, $back);
        } catch (AccountDeactivated $exception) {
            throw ProjectRejections::deactivated($exception, $form, $back);
        }

        return redirect()->route('projects.manage')->with('status', 'El proyecto se ha guardado.');
    }
}
