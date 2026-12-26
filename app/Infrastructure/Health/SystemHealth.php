<?php

declare(strict_types=1);

namespace App\Infrastructure\Health;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

final class SystemHealth
{
    private const int MAX_HEARTBEAT_AGE_IN_SECONDS = 180;

    /** @return array{database: bool, queue: bool} */
    public function check(): array
    {
        return [
            'database' => $this->passes(fn (): bool => DB::scalar('select 1') === 1),
            'queue' => $this->passes($this->heartbeatIsRecent(...)),
        ];
    }

    private function heartbeatIsRecent(): bool
    {
        $heartbeat = Cache::get(RecordQueueHeartbeat::CACHE_KEY);

        return is_numeric($heartbeat)
            && now()->getTimestamp() - (int) $heartbeat <= self::MAX_HEARTBEAT_AGE_IN_SECONDS;
    }

    /** @param callable(): bool $check */
    private function passes(callable $check): bool
    {
        try {
            return $check();
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
