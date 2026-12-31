<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\LivewireRoutes;
use Closure;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Todas las páginas piden cuenta, salvo las de esta lista (ADR 0014). Una página nueva nace cerrada.
 */
final class RequireAccount extends Authenticate
{
    /**
     * Las rutas que se abren sin cuenta. «health» ni siquiera pasa por aquí, porque está fuera del grupo
     * web para no depender de la sesión: figura para que la lista esté entera.
     */
    public const array PUBLIC_ROUTES = [
        'home',
        // La página de entrada y el envío de su formulario.
        'login',
        'login.submit',
        // La activación: quien abre su enlace aún no tiene contraseña.
        'activation',
        'activation.open',
        'activation.submit',
        'health',
        // No enseña datos, y en producción no existe.
        'catalogue',
        // El JavaScript de Livewire, el mismo para todos. Tampoco pasa por aquí: no necesita la sesión.
        LivewireRoutes::SCRIPT,
    ];

    /**
     * @param  Request  $request
     * @param  string  ...$guards
     */
    public function handle($request, Closure $next, ...$guards): Response
    {
        if ($request->routeIs(...self::PUBLIC_ROUTES)) {
            return $next($request);
        }

        $this->authenticate($request, $guards);

        /** @var Response $response */
        $response = $next($request);
        // Sin guardar en el navegador: tras salir, «atrás» no vuelve a enseñar la página.
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
