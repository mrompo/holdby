<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Closure;
use Illuminate\Cache\Lock;
use Illuminate\Support\Facades\Cache;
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
     * @param  array<string, int|null>  $windows  Cuándo acaba la ventana en la que se apuntó, por clave.
     */
    private function __construct(public readonly int $wait, private readonly array $windows) {}

    /** @param array<string, int> $limits Máximo por clave. */
    public static function reserve(array $limits): self
    {
        $wait = 0;
        $windows = [];

        foreach ($limits as $key => $maximum) {
            [$hits, $windows[$key]] = self::locked($key, function () use ($key): array {
                // Un contador que sobrevive a su ventana no puede contar en la siguiente.
                if (self::windowEnd($key) === null) {
                    RateLimiter::resetAttempts($key);
                }

                return [RateLimiter::hit($key, self::SECONDS), self::windowEnd($key)];
            });

            if ($hits > $maximum) {
                $wait = max($wait, 1, RateLimiter::availableIn($key));
            }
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
            self::locked($key, function () use ($key, $end): void {
                // Solo en su ventana: en otra, o sin ninguna, descontaría un fallo ajeno o bajaría de cero.
                if ($end !== null && self::windowEnd($key) === $end && RateLimiter::attempts($key) > 0) {
                    // Si el minuto acaba justo aquí, Laravel crea otro contador y le resta: se borra.
                    if (RateLimiter::decrement($key, self::SECONDS) < 0) {
                        RateLimiter::clear($key);
                    }
                }
            });
        }
    }

    /** Cuándo acaba la ventana en curso, o nada si no hay ninguna. La guarda RateLimiter en «:timer». */
    private static function windowEnd(string $key): ?int
    {
        $end = Cache::get($key.':timer');

        return is_numeric($end) && (int) $end > now()->getTimestamp() ? (int) $end : null;
    }

    /**
     * Mirar el contador y cambiarlo, sin que otra petición se cuele en medio.
     *
     * @template T
     *
     * @param  Closure(): T  $action
     * @return T
     */
    private static function locked(string $key, Closure $action): mixed
    {
        /** @var Lock $lock */
        $lock = Cache::lock($key.':lock', 5);

        // Se libera en milisegundos: sin esto, cada espera dura un cuarto de segundo.
        return $lock->betweenBlockedAttemptsSleepFor(10)->block(5, $action);
    }
}
