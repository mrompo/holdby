<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Access\PastedLink;
use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\Person;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Abre el enlace y pide la contraseña. No lo gasta. */
final class OpenActivationLinkController
{
    public function __invoke(Request $request, ActivationLinks $links): Response
    {
        // Los errores van en esta misma respuesta: redirigir obligaría a guardar el secreto en la sesión.
        if (PastedLink::isMissing($request)) {
            return response(view('activation.paste')->withErrors(['link' => 'Pega tu enlace.']), 422);
        }

        $secret = PastedLink::secret($request);
        $link = $secret === null ? null : $links->valid($secret);

        if ($link === null) {
            return response()->view('activation.dead', status: 404);
        }

        if ($request->user() !== null) {
            return response()->view('activation.signed-in', ['person' => Person::query()->findOrFail($link->person_id)]);
        }

        return response()->view('activation.form', ['secret' => $secret]);
    }
}
