<?php

namespace Tests;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

/** Un trabajo que siempre falla. */
final class FailingJob implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $message = 'Falla el trabajo') {}

    public function handle(): never
    {
        throw new RuntimeException($this->message);
    }
}
