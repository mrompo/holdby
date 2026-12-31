<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Organizations\LinkRegister;
use App\Http\Organizations\OwnOrganization;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Projects\ProjectTeam;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/** La ficha de una persona: sus datos, sus áreas, su cuenta y el registro de sus enlaces. */
final class ShowPersonController
{
    public function __invoke(Request $request, string $person, ProjectTeam $team): View
    {
        $found = OwnOrganization::person($request, $person);

        return view('people.show', [
            'person' => LinkRegister::summaries(new Collection([$found]))[0],
            // Activada alguna vez: su correo ya no se corrige.
            'emailFixed' => $found->first_activated_at !== null,
            'areas' => Area::query()->where('organization_id', $found->organization_id)->orderBy('name')->get(),
            'personAreas' => $found->areas->modelKeys(),
            // Mientras lidere alguno, su cuenta no se desactiva (CA-144).
            'led' => $team->ledBy($found),
            'history' => LinkRegister::history($found),
        ]);
    }
}
