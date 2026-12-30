<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession as LaravelStartSession;

/**
 * Laravel apunta en la sesión, y la sesión en la base de datos, la dirección de cada página que se abre.
 * La de un enlace de activación no: de él solo se guarda su huella.
 */
final class StartSession extends LaravelStartSession
{
    /**
     * @param  Session  $session
     */
    protected function storeCurrentUrl(Request $request, $session): void
    {
        if (! $request->routeIs('activation')) {
            parent::storeCurrentUrl($request, $session);
        }
    }
}
