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

    /** El día en la organización, que cambia a medianoche en su hora y no en la del servidor. */
    public function today(): CarbonImmutable
    {
        return $this->now()->setTimezone(config()->string('holdby.timezone'))->startOfDay();
    }
}
