<?php

use App\Http\Access\LandingPage;
use App\Http\Controllers\HealthController;
use App\Http\LivewireRoutes;
use App\Http\Middleware\AuthenticateSession;
use App\Http\Middleware\ProtectActivationLink;
use App\Http\Middleware\ProtectBrowser;
use App\Http\Middleware\RequireAccount;
use App\Http\Middleware\RequireOwnHost;
use App\Http\Middleware\StartSession;
use App\Http\Middleware\TrustConfiguredProxies;
use App\Infrastructure\Configuration\StartupConfiguration;
use App\Infrastructure\Logging\ConsoleFailures;
use App\Infrastructure\Logging\FailureLog;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession as LaravelStartSession;
use Illuminate\Support\Facades\Route;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        // Fuera del grupo web: la sesión usa la base de datos y taparía el fallo que se quiere detectar.
        then: function (): void {
            Route::get('/health', HealthController::class)->name('health');
            LivewireRoutes::keepOnlyUsed(app('router'), app('livewire'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend([ProtectBrowser::class, ProtectActivationLink::class, RequireOwnHost::class]);
        $middleware->replace(TrustProxies::class, TrustConfiguredProxies::class);
        // Todo cerrado por defecto: las páginas públicas son las de su lista (ADR 0014).
        $middleware->web(
            // Si la contraseña cambia, las sesiones abiertas en otros equipos dejan de valer (RF-04, RF-37).
            append: [AuthenticateSession::class, RequireAccount::class],
            replace: [LaravelStartSession::class => StartSession::class],
        );
        // Quien ya ha entrado y abre la entrada va a la misma página que al entrar.
        $middleware->redirectUsersTo(fn (Request $request): string => LandingPage::for($request->user()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // En lugar del registro de Laravel, que escribe los valores de las consultas (RNF-10).
        $exceptions->report(fn (Throwable $failure) => app(FailureLog::class)->write($failure))->stop();
    })->create();

$app->singleton(ExceptionHandler::class, ConsoleFailures::class);

// En la consola, Laravel usa «APP_URL» antes de que la app arranque: con una mal escrita fallaría él, sin decir cuál es.
$app->beforeBootstrapping(SetRequestForConsole::class, function (Application $app): void {
    if (StartupConfiguration::isNeeded($app)) {
        StartupConfiguration::ensureValid();
    }
});

return $app;
