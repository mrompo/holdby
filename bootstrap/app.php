<?php

use App\Http\Controllers\HealthController;
use App\Http\Middleware\RequireAccount;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        // Fuera del grupo web: la sesión usa la base de datos y taparía el fallo que se quiere detectar.
        then: function (): void {
            Route::get('/health', HealthController::class)->name('health');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Todo cerrado por defecto: las páginas públicas son las de su lista (ADR 0014).
        $middleware->web(append: [RequireAccount::class]);
        // Quien ya ha entrado y abre la entrada va a la misma página que al entrar.
        $middleware->redirectUsersTo(fn (): string => route('projects'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
