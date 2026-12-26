<?php

declare(strict_types=1);

namespace App\Infrastructure\Configuration;

use RuntimeException;

final class RequiredVariables
{
    public const array NAMES = [
        'APP_ENV',
        'APP_KEY',
        'APP_URL',
        'DB_HOST',
        'DB_DATABASE',
        'DB_USERNAME',
        'DB_PASSWORD',
        'MAIL_MAILER',
        'MAIL_FROM_ADDRESS',
    ];

    /** @param list<string> $missing */
    public static function ensureNoneMissing(array $missing): void
    {
        if ($missing !== []) {
            throw new RuntimeException(
                'HoldBy no puede arrancar. Faltan variables de entorno: '.implode(', ', $missing).'. Mira .env.example.',
            );
        }
    }
}
