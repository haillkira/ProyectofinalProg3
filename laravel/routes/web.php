<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Middleware\EnsureAdministrator;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('categories.index'));
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class,'store'])->middleware('throttle:5,1');
});
Route::post('/logout', [AuthController::class,'destroy'])->middleware('auth')->name('logout');
Route::middleware(['auth',EnsureAdministrator::class])->group(function () {
    // Todos los formularios modificadores envían POST, de acuerdo con la especificación del curso.
    Route::get('/categories', [CategoryController::class,'index'])->name('categories.index');
    Route::get('/categories/create', [CategoryController::class,'create'])->name('categories.create');
    Route::post('/categories', [CategoryController::class,'store'])->name('categories.store');
    Route::get('/categories/{category}/edit', [CategoryController::class,'edit'])->name('categories.edit');
    Route::post('/categories/{category}/update', [CategoryController::class,'update'])->name('categories.update');
    Route::post('/categories/{category}/delete', [CategoryController::class,'destroy'])->name('categories.destroy');
});
