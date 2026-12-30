<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\CreateArea;
use App\Application\Organizations\NameTaken;
use App\Http\Organizations\OrganizationInput;
use App\Http\Organizations\OwnOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CreateAreaController
{
    public function __invoke(Request $request, CreateArea $create): RedirectResponse
    {
        $data = OrganizationInput::validate($request, 'create', ['name' => 'Escribe el nombre del área.'], route('areas'));

        try {
            $create->handle(OwnOrganization::actor($request), $data['name']);
        } catch (NameTaken) {
            throw OrganizationInput::reject('create', 'name', 'Ya hay un área con ese nombre.', route('areas'));
        }

        return redirect()->route('areas')->with('status', 'El área se ha creado.');
    }
}
