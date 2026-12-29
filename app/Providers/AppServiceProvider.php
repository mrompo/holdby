<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Access\LoginMethod;
use App\Http\Access\LoginMethods;
use App\Http\Access\PasswordLoginMethod;
use App\Infrastructure\Configuration\RequiredVariables;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    // Se ejecutan antes de que exista la configuración: al instalar y al construir la imagen.
    private const array COMMANDS_WITHOUT_CONFIGURATION = ['key:generate', 'package:discover'];

    public function register(): void
    {
        // Un método de entrada nuevo se añade a esta lista.
        $this->app->tag([PasswordLoginMethod::class], LoginMethod::class);
        $this->app->when(LoginMethods::class)->needs('$methods')->giveTagged(LoginMethod::class);
    }

    public function boot(Application $app): void
    {
        if ($app->runningConsoleCommand(self::COMMANDS_WITHOUT_CONFIGURATION)) {
            return;
        }

        /** @var list<string> $missing */
        $missing = config('holdby.missing_variables');

        RequiredVariables::ensureNoneMissing($missing);
        $app->make(LoginMethods::class)->ensureValid();
    }
}
