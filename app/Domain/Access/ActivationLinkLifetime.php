<?php

declare(strict_types=1);

namespace App\Domain\Access;

use DateTimeImmutable;

/** Cuánto vale un enlace de activación (RF-04). */
final class ActivationLinkLifetime
{
    public static function expiresAt(DateTimeImmutable $now, bool $everActivated): DateTimeImmutable
    {
        // El de recuperación abre una cuenta que ya tiene historial, y por eso dura menos.
        return $now->modify($everActivated ? '+48 hours' : '+168 hours');
    }
}
