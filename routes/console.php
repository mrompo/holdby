<?php

use App\Infrastructure\Cache\PruneExpiredCache;
use App\Infrastructure\Health\RecordQueueHeartbeat;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new RecordQueueHeartbeat)->everyMinute();
Schedule::call(new PruneExpiredCache)->name('limpiar-cache-caducada')->hourly();
