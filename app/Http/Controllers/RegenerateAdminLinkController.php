<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Organizations\RegenerateAdminLink;
use App\Http\Access\ActivationMessage;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class RegenerateAdminLinkController
{
    public function __invoke(Request $request, string $organization, string $person, RegenerateAdminLink $regenerate): View
    {
        $found = Organization::query()->findOrFail($organization);
        /** @var Person $actor */
        $actor = $request->user();

        $link = $regenerate->handle($actor, $found->id, (int) $person);

        return view('organizations.link', [
            'title' => 'Enlace nuevo',
            'person' => $link->person,
            'message' => ActivationMessage::for($link, $found->name),
        ]);
    }
}
