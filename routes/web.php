<?php

use App\Http\Controllers\ActivateAccountController;
use App\Http\Controllers\AddMemberController;
use App\Http\Controllers\ApproveBlockerController;
use App\Http\Controllers\AskReasonController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CorrectAdminEmailController;
use App\Http\Controllers\CreateAreaController;
use App\Http\Controllers\CreateFeatureController;
use App\Http\Controllers\CreateOrganizationController;
use App\Http\Controllers\CreatePersonController;
use App\Http\Controllers\CreateProjectController;
use App\Http\Controllers\DeactivatePersonController;
use App\Http\Controllers\EditBlockerController;
use App\Http\Controllers\ListAreasController;
use App\Http\Controllers\ListOrganizationsController;
use App\Http\Controllers\ListOwnProjectsController;
use App\Http\Controllers\ListPeopleController;
use App\Http\Controllers\ListProjectsController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\NewBlockerController;
use App\Http\Controllers\NewFeatureController;
use App\Http\Controllers\OpenActivationLinkController;
use App\Http\Controllers\ReactivatePersonController;
use App\Http\Controllers\RegenerateAdminLinkController;
use App\Http\Controllers\RegeneratePersonLinkController;
use App\Http\Controllers\RenameAreaController;
use App\Http\Controllers\RenameOrganizationController;
use App\Http\Controllers\SetAdministratorController;
use App\Http\Controllers\SetPersonAreasController;
use App\Http\Controllers\ShowBlockerController;
use App\Http\Controllers\ShowFeatureController;
use App\Http\Controllers\ShowOwnProjectController;
use App\Http\Controllers\ShowPersonController;
use App\Http\Controllers\ShowProjectController;
use App\Http\Controllers\SignInController;
use App\Http\Controllers\TurnDownBlockerController;
use App\Http\Controllers\UpdateFeatureController;
use App\Http\Controllers\UpdatePersonController;
use App\Http\Controllers\UpdateProjectController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/componentes', CatalogueController::class)->name('catalogue');

Route::middleware('guest')->group(function (): void {
    Route::get('/entrar', LoginController::class)->name('login');
    Route::post('/entrar/{method}', SignInController::class)->name('login.submit');
});

// Públicas: quien las abre aún no tiene contraseña. El secreto del enlace nunca va en la dirección, que se queda
// en los registros del servidor: llega en el cuerpo.
Route::view('/activar', 'activation.paste')->name('activation');
Route::post('/activar/enlace', OpenActivationLinkController::class)->name('activation.open');
Route::post('/activar/contrasena', ActivateAccountController::class)->name('activation.submit');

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

// Solo quien administra la organización, y solo la suya.
Route::middleware('can:administer-organization')->group(function (): void {
    Route::view('/configuracion', 'settings')->name('settings');
    Route::get('/areas', ListAreasController::class)->name('areas');
    Route::post('/areas', CreateAreaController::class)->name('areas.store');
    Route::post('/areas/{area}', RenameAreaController::class)->where('area', '[0-9]{1,18}')->name('areas.rename');
    Route::get('/personas', ListPeopleController::class)->name('people');
    Route::post('/personas', CreatePersonController::class)->name('people.store');
    Route::prefix('/personas/{person}')->where(['person' => '[0-9]{1,18}'])->group(function (): void {
        Route::get('/', ShowPersonController::class)->name('people.show');
        Route::post('/datos', UpdatePersonController::class)->name('people.update');
        Route::post('/areas', SetPersonAreasController::class)->name('people.areas');
        Route::post('/administracion', SetAdministratorController::class)->name('people.administration');
        Route::post('/enlace', RegeneratePersonLinkController::class)->name('people.link');
        Route::post('/desactivar', DeactivatePersonController::class)->name('people.deactivate');
        Route::post('/activar', ReactivatePersonController::class)->name('people.reactivate');
    });
    // Aparte de «/proyectos», que es de cada persona: administrar no da permisos en ninguno (RF-02).
    Route::get('/configuracion/proyectos', ListProjectsController::class)->name('projects.manage');
    Route::post('/configuracion/proyectos', CreateProjectController::class)->name('projects.manage.store');
    Route::prefix('/configuracion/proyectos/{project}')->where(['project' => '[0-9]{1,18}'])->group(function (): void {
        Route::get('/', ShowProjectController::class)->name('projects.manage.show');
        Route::post('/', UpdateProjectController::class)->name('projects.manage.update');
    });
});

// Piden cuenta, como toda ruta que no esté en la lista de RequireAccount.
Route::middleware('can:have-projects')->group(function (): void {
    Route::get('/proyectos', ListOwnProjectsController::class)->name('projects');
    // Qué se puede hacer en cada uno lo dicen los permisos de quien lo abre en ese proyecto (RNF-02).
    Route::get('/proyectos/{project}', ShowOwnProjectController::class)->where('project', '[0-9]{1,18}')->name('projects.show');
    Route::post('/proyectos/{project}/miembros', AddMemberController::class)->where('project', '[0-9]{1,18}')->name('projects.members.add');
    Route::prefix('/proyectos/{project}')->where(['project' => '[0-9]{1,18}'])->group(function (): void {
        Route::get('/bloqueos/nuevo', NewBlockerController::class)->name('blockers.new');
        Route::get('/features/nueva', NewFeatureController::class)->name('features.new');
        Route::post('/features', CreateFeatureController::class)->name('features.store');
    });
    Route::get('/bloqueos/{blocker}', ShowBlockerController::class)->where('blocker', '[0-9]{1,18}')->name('blockers.show');
    Route::get('/bloqueos/{blocker}/corregir', EditBlockerController::class)->where('blocker', '[0-9]{1,18}')->name('blockers.edit');
    Route::get('/bloqueos/{blocker}/aprobar', ApproveBlockerController::class)->where('blocker', '[0-9]{1,18}')->name('blockers.approve');
    // «devolver» y «descartar»: los valores de TurnDown.
    Route::get('/bloqueos/{blocker}/{decision}', AskReasonController::class)->where('blocker', '[0-9]{1,18}')->name('blockers.turn-down');
    Route::post('/bloqueos/{blocker}/{decision}', TurnDownBlockerController::class)->where('blocker', '[0-9]{1,18}')->name('blockers.turn-down.store');
    Route::get('/features/{feature}', ShowFeatureController::class)->where('feature', '[0-9]{1,18}')->name('features.show');
    Route::post('/features/{feature}', UpdateFeatureController::class)->where('feature', '[0-9]{1,18}')->name('features.update');
});
Route::post('/salir', LogoutController::class)->name('logout');
