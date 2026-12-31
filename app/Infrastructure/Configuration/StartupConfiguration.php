<?php

declare(strict_types=1);

namespace App\Infrastructure\Configuration;

use Illuminate\Foundation\Application;

/** Lo que la app necesita para arrancar. Con algo que falta o está mal escrito, se para y dice qué es. */
final class StartupConfiguration
{
    // Se ejecutan antes de que exista la configuración: al instalar y al construir la imagen.
    private const array COMMANDS_WITHOUT_CONFIGURATION = ['key:generate', 'package:discover'];

    public static function isNeeded(Application $app): bool
    {
        return ! $app->runningConsoleCommand(self::COMMANDS_WITHOUT_CONFIGURATION);
    }

    public static function ensureValid(): void
    {
        /** @var list<string> $missing */
        $missing = config('holdby.missing_variables');
        RequiredVariables::ensureNoneMissing($missing);

        PublicAddress::ensureValid(config()->string('app.url'));

        /** @var list<string> $proxies */
        $proxies = config('holdby.trusted_proxies');
        TrustedProxiesList::ensureValid($proxies);
    }
}
