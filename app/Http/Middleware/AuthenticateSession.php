<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession as LaravelAuthenticateSession;

/**
 * Cierra las sesiones que se abrieron con una contraseña que ya no es. En la activación sigue sin cuenta
 * en lugar de mandar a la entrada: eso apuntaría en la sesión la dirección, que lleva el enlace.
 */
final class AuthenticateSession extends LaravelAuthenticateSession
{
    /**
     * @param  Request  $request
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        try {
            return parent::handle($request, $next);
        } catch (AuthenticationException $exception) {
            if (! $request->routeIs('activation', 'activation.submit')) {
                throw $exception;
            }

            // Al cerrar se vació la sesión, también el testigo de los formularios.
            $request->session()->regenerateToken();

            return $next($request);
        }
    }
}
