<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession as LaravelStartSession;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laravel apunta en la sesión, y la sesión en la base de datos, la dirección de cada página que se abre.
 * La de un enlace de activación no: de él solo se guarda su huella.
 */
final class StartSession extends LaravelStartSession
{
    /**
     * Quien abre la portada sin cookie de sesión no ha entrado: se le enseña con una sesión que no se guarda y sin
     * darle ninguna cookie (RNF-11).
     *
     * @param  Session  $session
     */
    protected function handleStatefulRequest(Request $request, $session, Closure $next): mixed
    {
        if (! $request->routeIs('home') || filled($request->cookies->get($session->getName()))) {
            return parent::handleStatefulRequest($request, $session, $next);
        }

        $request->setLaravelSession($session);
        /** @var Response $response */
        $response = $next($request);
        // La que añade Laravel para los formularios, que la portada no tiene.
        $response->headers->remove('Set-Cookie');

        return $response;
    }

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
