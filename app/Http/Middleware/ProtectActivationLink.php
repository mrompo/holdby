<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mientras vale, el enlace equivale a la cuenta: ni se envía a otras páginas ni se guarda en el navegador. Va por la
 * dirección y no por la ruta: las de los enlaces antiguos, que llevan el secreto, ya no tienen ninguna.
 */
final class ProtectActivationLink
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('activar', 'activar/*')) {
            $response->headers->set('Referrer-Policy', 'no-referrer');
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        return $response;
    }
}
