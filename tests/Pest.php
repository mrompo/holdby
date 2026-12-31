<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

require_once __DIR__.'/Files.php';

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature', 'Browser');

// Con dos conexiones a la vez no sirve una transacción por prueba: cada una empieza con la base recién creada.
pest()->extend(TestCase::class)
    ->beforeEach(fn () => Artisan::call('migrate:fresh'))
    ->afterEach(fn () => RefreshDatabaseState::$migrated = false)
    ->in('Concurrency');
