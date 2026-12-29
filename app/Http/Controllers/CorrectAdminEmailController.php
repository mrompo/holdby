<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\AccountAlreadyActivated;
use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Organizations\CorrectFirstAdminEmail;
use App\Application\Organizations\EmailTaken;
use App\Application\Organizations\SameEmail;
use App\Http\Access\ActivationMessage;
use App\Http\Organizations\OrganizationInput;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class CorrectAdminEmailController
{
    public function __invoke(Request $request, string $organization, string $person, CorrectFirstAdminEmail $correct): View|Response
    {
        $found = Organization::query()->findOrFail($organization);
        $id = Person::query()->where('organization_id', $found->id)->findOrFail($person)->id;
        $bag = "email-{$id}";
        $data = OrganizationInput::validate($request, $bag, ['email' => 'Escribe su correo.']);

        /** @var Person $actor */
        $actor = $request->user();

        $seen = OrganizationInput::seen($request, 'current_email', $bag, 'email');

        try {
            $link = $correct->handle($actor, $found->id, $id, $seen, $data['email']);
        } catch (ChangedMeanwhile) {
            return response()->view('organizations.changed', status: 409);
        } catch (EmailTaken) {
            throw OrganizationInput::reject($bag, 'email', 'Ya hay una cuenta con ese correo.');
        } catch (SameEmail) {
            throw OrganizationInput::reject($bag, 'email', 'Es el correo que ya tiene. Para darle otro enlace, usa «Regenerar enlace».');
        } catch (AccountAlreadyActivated) {
            throw OrganizationInput::reject($bag, 'email', 'Esta cuenta ya se ha activado: su correo no se puede cambiar.');
        }

        return view('organizations.link', [
            'title' => 'Correo corregido',
            'person' => $link->person,
            'message' => ActivationMessage::for($link, $found->name),
        ]);
    }
}
