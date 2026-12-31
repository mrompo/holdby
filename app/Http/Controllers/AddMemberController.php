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
use App\Http\Projects\ProjectPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/** El líder o su suplente añaden a un miembro desde la página del proyecto. */
final class AddMemberController
{
    /** Los errores de este formulario, aparte de los que tenga después la página. */
    private const string BAG = 'member';

    public function __invoke(Request $request, string $project, ProjectAccess $access, AddMember $add, ProjectPage $page): RedirectResponse|Response
    {
        // Antes de validar: sin permiso se responde lo mismo, se envíe lo que se envíe.
        $id = $access->project($request, $project, ProjectPermission::AddMembers)->id;
        $back = route('projects.show', $id);
        $personId = OrganizationInput::id($request->input('person')) ?? throw OrganizationInput::reject(self::BAG, 'person', 'Elige a quién añadir.', $back);
        // La página no ofrece a quien no se puede añadir: solo se llega si algo ha cambiado mientras tanto.
        $conflict = fn (string $message): Response => response($page->view($request, $project)->with(
            'errors',
            (new ViewErrorBag)->put(self::BAG, new MessageBag(['person' => $message])),
        ), 409);

        try {
            $person = $add->handle(OwnOrganization::actor($request), $id, $personId);
        } catch (RepeatedPerson) {
            return $conflict('Esa persona ya está en el proyecto.');
        } catch (CannotBeAdded) {
            return $conflict('No se puede añadir a esa persona. Elige a otra de la lista.');
        } catch (TooManyMembers) {
            return $conflict('No cabe nadie más: un proyecto tiene '.Team::MAX_MEMBERS.' miembros como máximo.');
        }

        return redirect()->to($back)->with('status', "{$person->name} ya está en el proyecto.");
    }
}
