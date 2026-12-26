<?php

use App\Infrastructure\Health\RecordQueueHeartbeat;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new RecordQueueHeartbeat)->everyMinute();
