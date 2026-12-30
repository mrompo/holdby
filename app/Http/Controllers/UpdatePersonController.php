<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\AccountAlreadyActivated;
use App\Application\Organizations\AccountDeactivated;
use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Organizations\EmailTaken;
use App\Application\Organizations\UpdatePerson;
use App\Http\Access\ActivationMessage;
use App\Http\Organizations\OrganizationInput;
use App\Http\Organizations\OwnOrganization;
use App\Http\Organizations\PersonRejections;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class UpdatePersonController
{
    public function __invoke(Request $request, string $person, UpdatePerson $update): View|RedirectResponse|Response
    {
        $id = OwnOrganization::person($request, $person)->id;
        $back = route('people.show', $id);
        $data = OrganizationInput::validate($request, 'details', [
            'name' => 'Escribe su nombre.',
            'email' => 'Escribe su correo.',
        ], $back);
        $seenName = OrganizationInput::seen($request, 'current_name', 'details', 'name', $back);
        $seenEmail = OrganizationInput::seen($request, 'current_email', 'details', 'email', $back);

        try {
            $link = $update->handle(OwnOrganization::actor($request), $id, $seenName, $seenEmail, $data['name'], $data['email']);
        } catch (ChangedMeanwhile) {
            return response()->view('organizations.changed', ['back' => $back], 409);
        } catch (EmailTaken) {
            throw OrganizationInput::reject('details', 'email', 'Ya hay una cuenta con ese correo.', $back);
        } catch (AccountAlreadyActivated) {
            throw OrganizationInput::reject('details', 'email', 'Esta cuenta ya se ha activado: su correo no se puede cambiar.', $back);
        } catch (AccountDeactivated) {
            throw PersonRejections::deactivated($back);
        }

        if ($link === null) {
            return redirect()->to($back)->with('status', 'Los datos se han guardado.');
        }

        return view('organizations.link', [
            'title' => 'Correo corregido',
            'person' => $link->person,
            'message' => ActivationMessage::for($link, OwnOrganization::name($request)),
            'back' => $back,
            'backLabel' => 'Volver a su ficha',
        ]);
    }
}
