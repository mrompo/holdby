<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\AccountDeactivated;
use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Organizations\SetPersonAreas;
use App\Http\Organizations\OrganizationInput;
use App\Http\Organizations\OwnOrganization;
use App\Http\Organizations\PersonRejections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class SetPersonAreasController
{
    public function __invoke(Request $request, string $person, SetPersonAreas $set): RedirectResponse|Response
    {
        $id = OwnOrganization::person($request, $person)->id;
        $back = route('people.show', $id);
        $areas = OrganizationInput::areaIds($request, 'areas', 'areas', $back);
        $seen = OrganizationInput::areaIds($request, 'current_areas', 'areas', $back);

        try {
            $set->handle(OwnOrganization::actor($request), $id, $seen, $areas);
        } catch (ChangedMeanwhile) {
            return response()->view('organizations.changed', ['back' => $back], 409);
        } catch (AccountDeactivated) {
            throw PersonRejections::deactivated($back);
        }

        return redirect()->to($back)->with('status', 'Sus áreas se han guardado.');
    }
}
