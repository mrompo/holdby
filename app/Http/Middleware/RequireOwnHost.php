<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Infrastructure\Configuration\PublicAddress;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Solo se abre con el nombre de «APP_URL» (RNF-16): el que trae la petición lo escribe quien llama, y acabaría en las
 * direcciones y redirecciones de la página.
 */
final class RequireOwnHost
{
    /** La marca de una petición que ha llegado con otro nombre. */
    public const string FOREIGN = 'holdby.foreign_host';

    public function __construct(private readonly Application $app) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        // Al desarrollar da igual «localhost» que «127.0.0.1».
        if ($this->app->environment('local', 'testing')) {
            return $next($request);
        }

        if (self::hostOf($request) === PublicAddress::name()) {
            return $next($request);
        }

        // Lo que se responda se escribe con el nombre bueno.
        $request->attributes->set(self::FOREIGN, true);
        $request->headers->set('HOST', PublicAddress::nameAndPort());

        // La comprobación del sistema la llama quien aloja la app, por su dirección interna.
        if (! $request->is('health')) {
            abort(400);
        }

        return $next($request);
    }

    private static function hostOf(Request $request): ?string
    {
        try {
            return $request->getHost();
        } catch (SuspiciousOperationException) {
            return null;
        }
    }
}
