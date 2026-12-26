<?php

declare(strict_types=1);

namespace App\Infrastructure\Health;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/**
 * Lo encolan las tareas programadas cada minuto y lo ejecuta la cola.
 * Si el latido es reciente, funcionan las dos.
 */
final class RecordQueueHeartbeat implements ShouldQueue
{
    use Queueable;

    public const string CACHE_KEY = 'health:queue-heartbeat';

    public function handle(): void
    {
        Cache::forever(self::CACHE_KEY, now()->getTimestamp());
    }
}
