<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Infrastructure\Access\Person;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession as LaravelAuthenticateSession;

/**
 * Cierra las sesiones de una cuenta sin activar y las que se abrieron con una contraseña que ya no es. En la activación
 * sigue sin cuenta en lugar de mandar a la entrada: el navegador se llevaría allí el secreto y habría que volver a abrir
 * el enlace.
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
            $user = $request->user();

            // Desactivarla cierra sus sesiones al momento (RF-46). No basta con la contraseña: se queda sin
            // ella, y Laravel no compara la sesión de una cuenta que no la tiene.
            if ($user instanceof Person && $user->activated_at === null) {
                $this->logout($request);
            }

            return parent::handle($request, $next);
        } catch (AuthenticationException $exception) {
            if (! $request->routeIs('activation', 'activation.*')) {
                throw $exception;
            }

            // Al cerrar se vació la sesión, también el testigo de los formularios.
            $request->session()->regenerateToken();

            return $next($request);
        }
    }
}
