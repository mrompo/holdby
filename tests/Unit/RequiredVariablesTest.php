<?php

use App\Infrastructure\Configuration\RequiredVariables;

test('deja arrancar si no falta ninguna variable', function () {
    RequiredVariables::ensureNoneMissing([]);
})->throwsNoExceptions();

test('dice todas las variables que faltan', function () {
    RequiredVariables::ensureNoneMissing(['APP_KEY', 'DB_PASSWORD']);
})->throws(RuntimeException::class, 'APP_KEY, DB_PASSWORD');
