<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Infrastructure\Health\SystemHealth;
use Illuminate\Http\JsonResponse;

final class HealthController
{
    public function __invoke(SystemHealth $health): JsonResponse
    {
        $checks = $health->check();
        $healthy = ! in_array(false, $checks, true);

        return response()->json([
            'status' => $healthy ? 'ok' : 'error',
            'version' => config('holdby.version'),
            'checks' => $checks,
        ], $healthy ? 200 : 503)->header('Cache-Control', 'no-store');
    }
}
