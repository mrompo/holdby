<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Infrastructure\Configuration\PublicAddress;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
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

    private const int SECONDS_BETWEEN_NOTES = 60;

    private const int LONGEST_NOTED_NAME = 100;

    public function __construct(private readonly Application $app) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        // Al desarrollar da igual «localhost» que «127.0.0.1».
        if ($this->app->environment('local', 'testing')) {
            return $next($request);
        }

        $received = self::hostOf($request);

        if ($received === PublicAddress::name()) {
            return $next($request);
        }

        // Lo que se responda se escribe con el nombre bueno.
        $request->attributes->set(self::FOREIGN, true);
        $request->headers->set('HOST', PublicAddress::nameAndPort());

        // La comprobación del sistema la llama quien aloja la app, por su dirección interna.
        if (! $request->is('health')) {
            self::note($received);
            abort(400);
        }

        return $next($request);
    }

    /**
     * Si es el proxy quien cambia el nombre, no se abre ninguna página y «/health» dice que todo va bien. De vez en
     * cuando, para que nadie llene el registro, y en un archivo, para que valga también sin base de datos. Si no se puede
     * guardar cuándo se apuntó, no se apunta: sería cada vez.
     */
    private static function note(?string $received): void
    {
        if (rescue(fn (): bool => Cache::store('file')->add('foreign-host-noted', true, self::SECONDS_BETWEEN_NOTES), false, false)) {
            Log::error('Han pedido HoldBy con un nombre que no es el de APP_URL. Si es el tuyo, revisa APP_URL y que el proxy pase el Host.', [
                'received' => $received === null ? 'un nombre imposible' : Str::limit($received, self::LONGEST_NOTED_NAME),
                'expected' => PublicAddress::name(),
                'version' => config('holdby.version'),
            ]);
        }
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
