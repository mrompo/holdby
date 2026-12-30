<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\CreateOrganization;
use App\Application\Organizations\EmailTaken;
use App\Application\Organizations\NameTaken;
use App\Http\Access\ActivationMessage;
use App\Http\Organizations\OrganizationInput;
use App\Infrastructure\Access\Person;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Enseña el enlace en la misma respuesta: pasarlo a otra página obligaría a guardarlo. */
final class CreateOrganizationController
{
    public function __invoke(Request $request, CreateOrganization $create): View
    {
        $data = OrganizationInput::validate($request, 'create', [
            'organization_name' => 'Escribe el nombre de la organización.',
            'admin_name' => 'Escribe el nombre de quien la administrará.',
            'admin_email' => 'Escribe su correo.',
        ]);

        /** @var Person $actor */
        $actor = $request->user();

        try {
            $link = $create->handle($actor, $data['organization_name'], $data['admin_name'], $data['admin_email']);
        } catch (NameTaken) {
            throw OrganizationInput::reject('create', 'organization_name', 'Ya hay una organización con ese nombre.');
        } catch (EmailTaken) {
            throw OrganizationInput::reject('create', 'admin_email', 'Ya hay una cuenta con ese correo.');
        }

        return view('organizations.link', [
            'title' => 'Organización creada',
            'person' => $link->person,
            'message' => ActivationMessage::for($link, $data['organization_name']),
        ]);
    }
}
