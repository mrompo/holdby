<?php

declare(strict_types=1);

namespace App\Http\Middleware;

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
    public function __construct(private readonly Application $app) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        // Al desarrollar da igual «localhost» que «127.0.0.1». Y la comprobación del sistema la llama quien aloja la app,
        // por su dirección interna; no escribe ninguna dirección.
        if ($this->app->environment('local', 'testing') || $request->is('health')) {
            return $next($request);
        }

        $url = parse_url(config()->string('app.url'));
        $own = $url['host'] ?? ''; // Nunca vacío: la app no arranca sin él (PublicAddress).

        if (self::hostOf($request) !== strtolower($own)) {
            // La página de error se escribe con el nombre bueno.
            $request->headers->set('HOST', $own.(isset($url['port']) ? ':'.$url['port'] : ''));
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
