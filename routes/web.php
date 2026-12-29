<?php

use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\SignInController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/componentes', CatalogueController::class)->name('catalogue');

Route::middleware('guest')->group(function (): void {
    Route::get('/entrar', LoginController::class)->name('login');
    Route::post('/entrar/{method}', SignInController::class)->name('login.submit');
});

// Piden cuenta, como toda ruta que no esté en la lista de RequireAccount.
Route::view('/proyectos', 'projects')->name('projects');
Route::post('/salir', LogoutController::class)->name('logout');
