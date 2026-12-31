<?php

declare(strict_types=1);

namespace App\Providers;

use App\Console\SystemTerminal;
use App\Console\Terminal;
use App\Http\Access\LoginMethod;
use App\Http\Access\LoginMethods;
use App\Http\Access\PasswordLoginMethod;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Configuration\PublicAddress;
use App\Infrastructure\Configuration\RequiredVariables;
use App\Infrastructure\Configuration\TrustedProxiesList;
use App\Infrastructure\Logging\FailureLog;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Application;
use Illuminate\Queue\Events\JobPopping;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobTimedOut;
use Illuminate\Queue\TimeoutExceededException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    // Se ejecutan antes de que exista la configuración: al instalar y al construir la imagen.
    private const array COMMANDS_WITHOUT_CONFIGURATION = ['key:generate', 'package:discover'];

    public function register(): void
    {
        $this->app->singleton(FailureLog::class);
        $this->app->bind(Terminal::class, SystemTerminal::class);
        // Un método de entrada nuevo se añade a esta lista.
        $this->app->tag([PasswordLoginMethod::class], LoginMethod::class);
        $this->app->when(LoginMethods::class)->needs('$methods')->giveTagged(LoginMethod::class);
    }

    public function boot(Application $app): void
    {
        // Los roles guardan de qué tipo es quien los tiene: con un nombre corto, no depende del de la clase.
        Relation::morphMap(['person' => Person::class]);

        // Para que un fallo diga en qué trabajo de la cola o en qué tarea ha sido (RNF-10).
        $failures = $app->make(FailureLog::class);
        Event::listen(fn (JobProcessing $event) => $failures->job = $event->job->resolveName());
        // El que se hace en la propia petición, sin cola, solo da este aviso.
        Event::listen(fn (JobProcessed $event) => $failures->job = null);
        // Uno que falla no llega a «procesado», y se apunta después de su último aviso: se olvida al ir a por otro.
        Event::listen(fn (JobPopping $event) => $failures->job = null);
        // Al que tarda demasiado, Laravel le para el proceso sin avisar de ningún fallo.
        Event::listen(fn (JobTimedOut $event) => report(TimeoutExceededException::forJob($event->job)));
        Event::listen(fn (ScheduledTaskStarting $event) => $failures->task = $event->task->getSummaryForDisplay());
        Event::listen(fn (ScheduledTaskFinished $event) => $failures->task = null);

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
        PublicAddress::ensureValid(config()->string('app.url'));
        /** @var list<string> $proxies */
        $proxies = config('holdby.trusted_proxies');
        TrustedProxiesList::ensureValid($proxies);
        $app->make(LoginMethods::class)->ensureValid();
    }
}
