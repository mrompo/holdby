<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Organizations\NameTaken;
use App\Application\Organizations\RenameOrganization;
use App\Http\Organizations\OrganizationInput;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class RenameOrganizationController
{
    public function __invoke(Request $request, string $organization, RenameOrganization $rename): RedirectResponse|Response
    {
        $id = Organization::query()->findOrFail($organization)->id;
        $bag = "rename-{$id}";
        $data = OrganizationInput::validate($request, $bag, ['new_name' => 'Escribe el nombre de la organización.']);

        /** @var Person $actor */
        $actor = $request->user();

        $seen = OrganizationInput::seen($request, 'current_name', $bag, 'new_name');

        try {
            $rename->handle($actor, $id, $seen, $data['new_name']);
        } catch (ChangedMeanwhile) {
            return response()->view('organizations.changed', status: 409);
        } catch (NameTaken) {
            throw OrganizationInput::reject($bag, 'new_name', 'Ya hay una organización con ese nombre.');
        }

        return redirect()->route('organizations')->with('status', 'El nombre se ha cambiado.');
    }
}
