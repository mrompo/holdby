<?php

declare(strict_types=1);

namespace App\Infrastructure\Configuration;

use RuntimeException;

/**
 * La dirección pública (RNF-16). HoldBy solo se abre con su nombre: si no se puede leer, no se abriría ninguna página, y
 * la comprobación del sistema diría que todo va bien.
 */
final class PublicAddress
{
    public static function ensureValid(string $url): void
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false || preg_match('#^https?://#', $url) !== 1) {
            throw new RuntimeException(
                "HoldBy no puede arrancar. APP_URL no admite «{$url}»: tiene que ser completa, como https://holdby.example, y sin tildes ni eñes.",
            );
        }
    }
}
