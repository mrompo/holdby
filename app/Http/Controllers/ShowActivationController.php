<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\Person;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use SensitiveParameter;

/** La página del enlace. Abrirla no lo gasta. */
final class ShowActivationController
{
    public function __invoke(Request $request, #[SensitiveParameter] string $token, ActivationLinks $links): Response
    {
        $link = $links->valid($token);

        if ($link === null) {
            return response()->view('activation.dead', status: 404);
        }

        if ($request->user() !== null) {
            return response()->view('activation.signed-in', ['person' => Person::query()->findOrFail($link->person_id)]);
        }

        return response()->view('activation.form', ['token' => $token]);
    }
}
