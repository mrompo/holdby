<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Un intento de entrada apuntado en sus límites de un minuto. Se apunta antes de comprobarlo: si se
 * mirara primero y se apuntara después, muchas peticiones a la vez pasarían todas.
 */
final class LoginAttempts
{
    private const int SECONDS = 60;

    /**
     * @param  int  $wait  Segundos que faltan para poder intentarlo. Cero si se puede.
     * @param  array<string, int>  $windows  Cuándo acaba la ventana en la que se apuntó, por clave.
     */
    private function __construct(public readonly int $wait, private readonly array $windows) {}

    /** @param array<string, int> $limits Máximo por clave. */
    public static function reserve(array $limits): self
    {
        $wait = 0;
        $windows = [];

        foreach ($limits as $key => $maximum) {
            if (RateLimiter::hit($key, self::SECONDS) > $maximum) {
                $wait = max($wait, RateLimiter::availableIn($key));
            }

            $windows[$key] = self::windowEnd($key);
        }

        $attempt = new self($wait, $windows);

        // El rechazado no cuenta: insistir durante la espera no gasta los intentos de los demás.
        if ($wait > 0) {
            $attempt->release();
        }

        return $attempt;
    }

    /** Lo devuelve, porque no ha sido un fallo. */
    public function release(): void
    {
        foreach ($this->windows as $key => $end) {
            // Si aquella ventana ya ha caducado, se descontaría un fallo de la siguiente.
            if (self::windowEnd($key) === $end) {
                RateLimiter::decrement($key, self::SECONDS);
            }
        }
    }

    private static function windowEnd(string $key): int
    {
        return now()->getTimestamp() + RateLimiter::availableIn($key);
    }
}
