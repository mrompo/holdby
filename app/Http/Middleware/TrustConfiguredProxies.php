<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cree lo que un proxy dice de la visita solo si es uno de los configurados. Sustituye al de Laravel, que en
 * algunos alojamientos confía en cualquiera sin que se le pida, y que lee la dirección de una lista en la que
 * quien llama puede haber escrito.
 */
final class TrustConfiguredProxies
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var list<string> $proxies */
        $proxies = config('holdby.trusted_proxies');
        // Con dirección HTTPS ya se sabe que va por HTTPS (ProtectBrowser), y un proxy de dentro puede decir que no.
        $scheme = str_starts_with(config()->string('app.url'), 'https://') ? 0 : Request::HEADER_X_FORWARDED_PROTO;
        Request::setTrustedProxies($proxies, Request::HEADER_X_FORWARDED_FOR | $scheme);

        if ($request->isFromTrustedProxy()) {
            // Symfony solo sabe leer la dirección de aquí: se escribe la que da el proxy y se tira lo que trajera.
            $address = (string) $request->headers->get(config()->string('holdby.client_ip_header'));
            $request->headers->remove('X-Forwarded-For');

            if (filter_var($address, FILTER_VALIDATE_IP) !== false) {
                $request->headers->set('X-Forwarded-For', $address);
            }
        }

        return $next($request);
    }
}
