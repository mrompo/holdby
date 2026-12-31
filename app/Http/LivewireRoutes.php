<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use Livewire\LivewireManager;

/**
 * Livewire publica solo sus direcciones, y casi todas responden sin pedir cuenta. Aquí se quedan las dos que se
 * usan: la de su JavaScript, que es pública como los demás archivos (ADR 0014), y la que recibe lo que se hace
 * en un formulario, que pasa por la misma puerta que las páginas. Subir archivos, por ejemplo, desaparece.
 */
final class LivewireRoutes
{
    public const string SCRIPT = 'livewire.script';

    public static function keepOnlyUsed(Router $router, LivewireManager $livewire): void
    {
        $prefix = trim($livewire->getUriPrefix(), '/').'/';
        $update = trim($livewire->getUpdateUri(), '/');
        $kept = new RouteCollection;

        foreach ($router->getRoutes()->getRoutes() as $route) {
            $isScript = preg_match('#\Alivewire(\.min)?\.js\z#', substr($route->uri(), strlen($prefix))) === 1;

            if (str_starts_with($route->uri(), $prefix) && ! $isScript && $route->uri() !== $update) {
                continue;
            }

            if (str_starts_with($route->uri(), $prefix) && $isScript) {
                $route->name(self::SCRIPT);
            }

            $kept->add($route);
        }

        $router->setRoutes($kept);
    }
}
