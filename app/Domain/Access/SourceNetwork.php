<?php

declare(strict_types=1);

namespace App\Domain\Access;

/**
 * Desde dónde se intenta entrar, para contar los fallos (RNF-05). En IPv6, cada casa u oficina recibe una red entera
 * («/64») y puede cambiar de dirección en cada intento: cuenta la red.
 */
final class SourceNetwork
{
    private const int NETWORK_BYTES = 8;

    /** Con lo que empieza una dirección IPv4 escrita como IPv6. */
    private const string MAPPED_IPV4 = "\0\0\0\0\0\0\0\0\0\0\xff\xff";

    public static function of(string $address): string
    {
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
            return $address;
        }

        $bytes = (string) inet_pton($address);

        // Todas las IPv4 comparten ese principio: contarían como una sola.
        if (str_starts_with($bytes, self::MAPPED_IPV4)) {
            return (string) inet_ntop(substr($bytes, strlen(self::MAPPED_IPV4)));
        }

        return inet_ntop(str_pad(substr($bytes, 0, self::NETWORK_BYTES), strlen($bytes), "\0")).'/64';
    }
}
