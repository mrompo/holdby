<?php

declare(strict_types=1);

namespace App\Http;

use DateTimeImmutable;
use InvalidArgumentException;

/** Un día escrito en un campo de fecha, que el navegador envía como «2026-03-02». */
final class WrittenDate
{
    public const string UNREADABLE = 'No se ha entendido la fecha. Vuelve a escribirla.';

    /**
     * @return DateTimeImmutable|null Nada si está vacío.
     *
     * @throws InvalidArgumentException si no es una fecha
     */
    public static function read(string $written): ?DateTimeImmutable
    {
        if (trim($written) === '') {
            return null;
        }

        if (preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $written, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidArgumentException(self::UNREADABLE);
        }

        return new DateTimeImmutable($written);
    }
}
