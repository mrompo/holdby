<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Organizations\NameTaken;
use App\Application\Organizations\RenameArea;
use App\Http\Organizations\OrganizationInput;
use App\Http\Organizations\OwnOrganization;
use App\Infrastructure\Access\Area;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class RenameAreaController
{
    public function __invoke(Request $request, string $area, RenameArea $rename): RedirectResponse|Response
    {
        $actor = OwnOrganization::actor($request);
        // Antes de validar: el área de otra organización no existe, se envíe lo que se envíe.
        $id = Area::query()->where('organization_id', $actor->organization_id)->findOrFail($area)->id;
        $bag = "rename-{$id}";
        $data = OrganizationInput::validate($request, $bag, ['new_name' => 'Escribe el nombre del área.'], route('areas'));
        $seen = OrganizationInput::seen($request, 'current_name', $bag, 'new_name', route('areas'));

        try {
            $rename->handle($actor, $id, $seen, $data['new_name']);
        } catch (ChangedMeanwhile) {
            return response()->view('organizations.changed', ['back' => route('areas')], 409);
        } catch (NameTaken) {
            throw OrganizationInput::reject($bag, 'new_name', 'Ya hay un área con ese nombre.', route('areas'));
        }

        return redirect()->route('areas')->with('status', 'El nombre se ha cambiado.');
    }
}
