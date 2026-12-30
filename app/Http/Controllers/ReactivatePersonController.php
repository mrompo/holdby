<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\AccountNotDeactivated;
use App\Application\Organizations\ReactivatePerson;
use App\Http\Access\ActivationMessage;
use App\Http\Organizations\OwnOrganization;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class ReactivatePersonController
{
    public function __invoke(Request $request, string $person, ReactivatePerson $reactivate): View|Response
    {
        $id = OwnOrganization::person($request, $person)->id;
        $back = route('people.show', $id);

        try {
            $link = $reactivate->handle(OwnOrganization::actor($request), $id);
        } catch (AccountNotDeactivated) {
            // Solo se llega si otra persona la activó mientras tanto: la ficha no ofrece el botón.
            return response()->view('organizations.changed', ['back' => $back], 409);
        }

        return view('organizations.link', [
            'title' => 'Cuenta activada de nuevo',
            'person' => $link->person,
            'message' => ActivationMessage::for($link, OwnOrganization::name($request)),
            'back' => $back,
            'backLabel' => 'Volver a su ficha',
        ]);
    }
}
