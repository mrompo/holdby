<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\AccountDeactivated;
use App\Application\Organizations\NameTaken;
use App\Application\Projects\CreateProject;
use App\Domain\Projects\RepeatedPerson;
use App\Http\Organizations\OwnOrganization;
use App\Http\Projects\ProjectInput;
use App\Http\Projects\ProjectRejections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CreateProjectController
{
    public function __invoke(Request $request, CreateProject $create): RedirectResponse
    {
        $back = route('projects.manage');
        $form = ProjectInput::read($request, $back);

        try {
            $create->handle(OwnOrganization::actor($request), $form->name, $form->leaderId, $form->deputyId, $form->memberIds);
        } catch (NameTaken) {
            throw ProjectRejections::nameTaken($back);
        } catch (RepeatedPerson) {
            throw ProjectRejections::repeated($form, $back);
        } catch (AccountDeactivated $exception) {
            throw ProjectRejections::deactivated($exception, $form, $back);
        }

        return redirect()->to($back)->with('status', 'El proyecto se ha creado.');
    }
}
