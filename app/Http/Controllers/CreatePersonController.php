<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\CreatePerson;
use App\Application\Organizations\EmailTaken;
use App\Http\Access\ActivationMessage;
use App\Http\Organizations\OrganizationInput;
use App\Http\Organizations\OwnOrganization;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Enseña el enlace en la misma respuesta: pasarlo a otra página obligaría a guardarlo. */
final class CreatePersonController
{
    public function __invoke(Request $request, CreatePerson $create): View
    {
        $back = route('people');
        $data = OrganizationInput::validate($request, 'create', [
            'name' => 'Escribe su nombre.',
            'email' => 'Escribe su correo.',
        ], $back);
        $areas = OrganizationInput::areaIds($request, 'areas', 'create', $back);

        try {
            $link = $create->handle(OwnOrganization::actor($request), $data['name'], $data['email'], $areas);
        } catch (EmailTaken) {
            throw OrganizationInput::reject('create', 'email', 'Ya hay una cuenta con ese correo.', $back);
        }

        return view('organizations.link', [
            'title' => 'Persona creada',
            'person' => $link->person,
            'message' => ActivationMessage::for($link, OwnOrganization::name($request)),
            'back' => $back,
            'backLabel' => 'Volver a personas',
        ]);
    }
}
