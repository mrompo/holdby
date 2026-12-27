<?php

use App\Http\Controllers\CatalogueController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/componentes', CatalogueController::class)->name('catalogue');
