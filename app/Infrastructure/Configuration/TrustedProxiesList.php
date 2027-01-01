<?php

declare(strict_types=1);

namespace App\Infrastructure\Configuration;

use RuntimeException;

/**
 * Los proxies de los que se fía la app (RNF-16). Uno mal escrito no daría ningún aviso: la app no se fiaría de nadie y
 * todas las visitas parecerían la misma, o se fiaría de cualquiera.
 */
final class TrustedProxiesList
{
    /** @param list<string> $proxies */
    public static function ensureValid(array $proxies): void
    {
        foreach ($proxies as $proxy) {
            if (! self::isAddressOrRange($proxy)) {
                throw new RuntimeException(
                    "HoldBy no puede arrancar. TRUSTED_PROXIES no admite «{$proxy}»: solo direcciones, como 192.0.2.7, o rangos, como 10.0.0.0/8.",
                );
            }
        }
    }

    private static function isAddressOrRange(string $proxy): bool
    {
        $parts = explode('/', $proxy, 2);
        $address = $parts[0];
        $size = $parts[1] ?? null;

        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        $bits = str_contains($address, ':') ? 128 : 32;

        // Un rango «/0» son todas las direcciones: sería fiarse de cualquiera.
        return $size === null || (preg_match('/^[1-9]\d*$/', $size) === 1 && (int) $size <= $bits);
    }
}
