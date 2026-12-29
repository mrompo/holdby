<?php

declare(strict_types=1);

namespace App\Infrastructure\Time;

use Carbon\CarbonImmutable;

/** La hora, para lo que no puede leerla por su cuenta. */
final class Clock
{
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now();
    }
}
