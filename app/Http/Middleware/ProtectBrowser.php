<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Infrastructure\Configuration\PublicAddress;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dice al navegador qué puede hacer una página de HoldBy (RNF-16). Va el primero, para que lo lleven también las
 * páginas de error y la de mantenimiento.
 */
final class ProtectBrowser
{
    private const int YEAR_IN_SECONDS = 31_536_000;

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $secure = str_starts_with(config()->string('app.url'), 'https://');
        // Aunque el proxy no lo diga. Si no, la página pediría sus estilos y enviaría sus formularios sin HTTPS, y el
        // navegador los bloquearía. En la petición, para que valga también al volver a la página pedida.
        if ($secure) {
            $request->server->set('HTTPS', 'on');
        }

        // Se decide antes de escribir la página: Livewire lo pone él solo en lo que inserta.
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $response->headers->add([
            // Lo mismo que «frame-ancestors», para los navegadores que no lo entienden.
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        // La activación pone la suya, que es más estricta.
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'same-origin');
        }

        // La página de fallos de Laravel lleva sus guiones dentro. Solo sale al desarrollar.
        if (! (config()->boolean('app.debug') && $response->getStatusCode() === 500)) {
            $response->headers->set('Content-Security-Policy', self::contentPolicy($nonce, $request->attributes->getBoolean(RequireOwnHost::FOREIGN)));
        }

        if ($secure) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.self::YEAR_IN_SECONDS);
        }

        return $response;
    }

    /**
     * Solo lo que sirve la propia app. Los dibujos de los iconos van dentro de la hoja de estilos («data:»). Si se ha
     * abierto con otro nombre, la página de error pide sus estilos e iconos a la dirección pública.
     */
    private static function contentPolicy(string $nonce, bool $isForeign): string
    {
        $public = $isForeign ? ' '.PublicAddress::origin() : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'nonce-{$nonce}'{$public}",
            "img-src 'self' data:{$public}",
            "object-src 'none'",
            "base-uri 'none'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
