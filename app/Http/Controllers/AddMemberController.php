<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Projects\AddMember;
use App\Application\Projects\CannotBeAdded;
use App\Domain\Projects\ProjectPermission;
use App\Domain\Projects\RepeatedPerson;
use App\Domain\Projects\Team;
use App\Domain\Projects\TooManyMembers;
use App\Http\Organizations\OrganizationInput;
use App\Http\Organizations\OwnOrganization;
use App\Http\Projects\ProjectAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** El líder o su suplente añaden a un miembro desde la página del proyecto. */
final class AddMemberController
{
    /** Los errores de este formulario, aparte de los que tenga después la página. */
    private const string BAG = 'member';

    public function __invoke(Request $request, string $project, ProjectAccess $access, AddMember $add): RedirectResponse
    {
        // Antes de validar: sin permiso se responde lo mismo, se envíe lo que se envíe.
        $id = $access->project($request, $project, ProjectPermission::AddMembers)->id;
        $back = route('projects.show', $id);
        $reject = fn (string $message): ValidationException => OrganizationInput::reject(self::BAG, 'person', $message, $back);
        $personId = OrganizationInput::id($request->input('person')) ?? throw $reject('Elige a quién añadir.');

        try {
            $person = $add->handle(OwnOrganization::actor($request), $id, $personId);
        } catch (RepeatedPerson) {
            throw $reject('Esa persona ya está en el proyecto.');
        } catch (CannotBeAdded) {
            throw $reject('No se puede añadir a esa persona. Elige a otra de la lista.');
        } catch (TooManyMembers) {
            throw $reject('No cabe nadie más: un proyecto tiene '.Team::MAX_MEMBERS.' miembros como máximo.');
        }

        return redirect()->to($back)->with('status', "{$person->name} ya está en el proyecto.");
    }
}
