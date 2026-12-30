<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\AccountDeactivated;
use App\Application\Organizations\RegeneratePersonLink;
use App\Http\Access\ActivationMessage;
use App\Http\Organizations\OwnOrganization;
use App\Http\Organizations\PersonRejections;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class RegeneratePersonLinkController
{
    public function __invoke(Request $request, string $person, RegeneratePersonLink $regenerate): View
    {
        $id = OwnOrganization::person($request, $person)->id;
        $back = route('people.show', $id);

        try {
            $link = $regenerate->handle(OwnOrganization::actor($request), $id);
        } catch (AccountDeactivated) {
            throw PersonRejections::deactivated($back);
        }

        return view('organizations.link', [
            'title' => 'Enlace nuevo',
            'person' => $link->person,
            'message' => ActivationMessage::for($link, OwnOrganization::name($request)),
            'back' => $back,
            'backLabel' => 'Volver a su ficha',
        ]);
    }
}
