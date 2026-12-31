<?php

declare(strict_types=1);

namespace App\Providers;

use App\Console\SystemTerminal;
use App\Console\Terminal;
use App\Http\Access\LoginMethod;
use App\Http\Access\LoginMethods;
use App\Http\Access\PasswordLoginMethod;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Configuration\RequiredVariables;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    // Se ejecutan antes de que exista la configuración: al instalar y al construir la imagen.
    private const array COMMANDS_WITHOUT_CONFIGURATION = ['key:generate', 'package:discover'];

    public function register(): void
    {
        $this->app->bind(Terminal::class, SystemTerminal::class);
        // Un método de entrada nuevo se añade a esta lista.
        $this->app->tag([PasswordLoginMethod::class], LoginMethod::class);
        $this->app->when(LoginMethods::class)->needs('$methods')->giveTagged(LoginMethod::class);
    }

    public function boot(Application $app): void
    {
        // Los roles guardan de qué tipo es quien los tiene: con un nombre corto, no depende del de la clase.
        Relation::morphMap(['person' => Person::class]);

        Gate::define('administer-holdby', fn (Person $person): bool => $person->is_holdby_admin);
        // Ninguno de los dos niveles es del otro (ADR 0015).
        Gate::define('administer-organization', fn (Person $person): bool => $person->is_organization_admin);
        // Quien administra HoldBy no tiene proyectos ni ve los de nadie (RF-36).
        Gate::define('have-projects', fn (Person $person): bool => ! $person->is_holdby_admin);

        if ($app->runningConsoleCommand(self::COMMANDS_WITHOUT_CONFIGURATION)) {
            return;
        }

        /** @var list<string> $missing */
        $missing = config('holdby.missing_variables');

        RequiredVariables::ensureNoneMissing($missing);
        $app->make(LoginMethods::class)->ensureValid();
    }
}
