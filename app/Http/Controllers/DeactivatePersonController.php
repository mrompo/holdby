<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\DeactivatePerson;
use App\Application\Organizations\LastAdministrator;
use App\Application\Organizations\LeadsProjects;
use App\Http\Organizations\OwnOrganization;
use App\Http\Organizations\PersonRejections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class DeactivatePersonController
{
    public function __invoke(Request $request, string $person, DeactivatePerson $deactivate): RedirectResponse
    {
        $id = OwnOrganization::person($request, $person)->id;
        $back = route('people.show', $id);

        try {
            $deactivate->handle(OwnOrganization::actor($request), $id);
        } catch (LastAdministrator) {
            throw PersonRejections::lastAdministrator('account', 'account', $back);
        } catch (LeadsProjects $exception) {
            throw PersonRejections::leadsProjects($exception->projects, $back);
        }

        // Quien se desactiva a sí misma sale en su siguiente petición, que es esta redirección.
        return redirect()->to($back)->with('status', 'La cuenta se ha desactivado.');
    }
}
