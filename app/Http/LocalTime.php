<?php

declare(strict_types=1);

namespace App\Http;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;

/** Una fecha como la lee quien usa la app: en español y con la hora de Madrid. */
final class LocalTime
{
    public static function date(CarbonInterface $at): string
    {
        return self::format($at, 'D [de] MMMM [de] YYYY');
    }

    public static function dateTime(CarbonInterface $at): string
    {
        return self::format($at, 'D [de] MMMM [de] YYYY [a las] H:mm');
    }

    /** Un día sin hora, como una fecha límite: es el mismo en cualquier zona. */
    public static function day(DateTimeInterface $day): string
    {
        return CarbonImmutable::instance($day)->settings(['locale' => 'es'])->isoFormat('D [de] MMMM [de] YYYY');
    }

    private static function format(CarbonInterface $at, string $format): string
    {
        return $at->toImmutable()->setTimezone(config()->string('holdby.timezone'))->settings(['locale' => 'es'])->isoFormat($format);
    }
}
