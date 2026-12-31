<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        self::ensureTestDatabase($app);

        return $app;
    }

    /** Antes de migrar: las pruebas vacían la base de datos, y con otra configuración sería la de desarrollo. */
    public static function ensureTestDatabase(Application $app): void
    {
        if ($app->configurationIsCached()) {
            throw new RuntimeException("Las pruebas no se ejecutan con la configuración en caché. Borra {$app->getCachedConfigPath()}.");
        }

        $connection = config()->string('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($database !== 'holdby_test') {
            throw new RuntimeException('Las pruebas solo se ejecutan en la base «holdby_test», no en «'.(is_string($database) ? $database : '').'».');
        }
    }
}
