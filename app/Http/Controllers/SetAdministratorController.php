<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\AccountDeactivated;
use App\Application\Organizations\LastAdministrator;
use App\Application\Organizations\SetAdministrator;
use App\Http\Organizations\OrganizationInput;
use App\Http\Organizations\OwnOrganization;
use App\Http\Organizations\PersonRejections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SetAdministratorController
{
    public function __invoke(Request $request, string $person, SetAdministrator $set): RedirectResponse
    {
        $actor = OwnOrganization::actor($request);
        $id = OwnOrganization::person($request, $person)->id;
        $back = route('people.show', $id);
        $admin = $request->input('admin');

        if ($admin !== '0' && $admin !== '1') {
            throw OrganizationInput::reject('administration', 'admin', 'No se ha entendido el cambio. Vuelve a intentarlo.', $back);
        }

        try {
            $set->handle($actor, $id, $admin === '1');
        } catch (LastAdministrator) {
            throw PersonRejections::lastAdministrator('administration', 'admin', $back);
        } catch (AccountDeactivated) {
            throw PersonRejections::deactivated($back);
        }

        // Quien se la quita a sí misma ya no puede ver su ficha.
        if ($id === $actor->id && $admin === '0') {
            return redirect()->route('projects')->with('status', 'Ya no administras la organización.');
        }

        return redirect()->to($back)->with('status', $admin === '1' ? 'Ya administra la organización.' : 'Ya no administra la organización.');
    }
}
