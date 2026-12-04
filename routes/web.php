<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StorageController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    // Interfaz original
    Route::get('/', [AppController::class, 'index'])->name('home');
    Route::get('/modulos/{modulo}', [AppController::class, 'module'])->where('modulo', '[a-z]+')->name('modulo');

    // API de datos (base de datos)
    Route::get('/api/datos', [StorageController::class, 'index'])->name('datos.index');
    Route::post('/api/datos', [StorageController::class, 'store'])->name('datos.store');

    // Cerrar sesión
    Route::match(['get', 'post'], '/salir', [AuthController::class, 'logout'])->name('logout');
});
