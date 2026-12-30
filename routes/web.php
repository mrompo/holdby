<?php

use App\Http\Controllers\ActivateAccountController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CorrectAdminEmailController;
use App\Http\Controllers\CreateOrganizationController;
use App\Http\Controllers\ListOrganizationsController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\RegenerateAdminLinkController;
use App\Http\Controllers\RenameOrganizationController;
use App\Http\Controllers\ShowActivationController;
use App\Http\Controllers\SignInController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/componentes', CatalogueController::class)->name('catalogue');

Route::middleware('guest')->group(function (): void {
    Route::get('/entrar', LoginController::class)->name('login');
    Route::post('/entrar/{method}', SignInController::class)->name('login.submit');
});

// Públicas: quien las abre aún no tiene contraseña.
Route::get('/activar/{token}', ShowActivationController::class)->name('activation');
Route::post('/activar/{token}', ActivateAccountController::class)->name('activation.submit');

// Solo quien administra HoldBy (ADR 0015).
Route::middleware('can:administer-holdby')->group(function (): void {
    Route::get('/organizaciones', ListOrganizationsController::class)->name('organizations');
    Route::post('/organizaciones', CreateOrganizationController::class)->name('organizations.store');
    // Hasta 18 cifras: más no caben en la base de datos.
    Route::post('/organizaciones/{organization}', RenameOrganizationController::class)
        ->where('organization', '[0-9]{1,18}')->name('organizations.rename');
    Route::prefix('/organizaciones/{organization}/administradores/{person}')
        ->where(['organization' => '[0-9]{1,18}', 'person' => '[0-9]{1,18}'])
        ->group(function (): void {
            Route::post('/enlace', RegenerateAdminLinkController::class)->name('organizations.admins.link');
            Route::post('/correo', CorrectAdminEmailController::class)->name('organizations.admins.email');
        });
});

// Piden cuenta, como toda ruta que no esté en la lista de RequireAccount.
Route::view('/proyectos', 'projects')->middleware('can:have-projects')->name('projects');
Route::post('/salir', LogoutController::class)->name('logout');
