<?php

use App\Infrastructure\Configuration\RequiredVariables;

test('RNF-06: deja arrancar si no falta ninguna variable', function () {
    RequiredVariables::ensureNoneMissing([]);
})->throwsNoExceptions();

test('RNF-06: dice todas las variables que faltan', function () {
    RequiredVariables::ensureNoneMissing(['APP_KEY', 'DB_PASSWORD']);
})->throws(RuntimeException::class, 'APP_KEY, DB_PASSWORD');
