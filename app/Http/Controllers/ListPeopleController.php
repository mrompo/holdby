<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Organizations\LinkRegister;
use App\Http\Organizations\OwnOrganization;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\Person;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Las personas de la organización y el formulario para crear otra. */
final class ListPeopleController
{
    public function __invoke(Request $request): View
    {
        $organization = OwnOrganization::actor($request)->organization_id;
        $old = $request->old('areas');

        return view('people.index', [
            'people' => LinkRegister::summaries(
                Person::query()->where('organization_id', $organization)->orderBy('name')->orderBy('id')->get(),
            ),
            'areas' => Area::query()->where('organization_id', $organization)->orderBy('name')->get(),
            // Lo envía quien sea: un texto en lugar de una lista rompería la página.
            'checked' => is_array($old) ? $old : [],
        ]);
    }
}
