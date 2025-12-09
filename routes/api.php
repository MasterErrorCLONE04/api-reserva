<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\TableController;

// Rutas públicas de autenticación
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:20,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');

// Rutas protegidas (requieren autenticación)
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    // Rutas de autenticación
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout-all', [AuthController::class, 'logoutAll']);
    Route::get('/user', [AuthController::class, 'user']);

    // Rutas de usuarios (solo admin)
    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
    });

    // Rutas de reservas (bookings)
    Route::prefix('bookings')->group(function () {
        Route::get('/', [BookingController::class, 'index']);
        Route::post('/', [BookingController::class, 'store']); // cualquier usuario autenticado crea su propia reserva
        Route::get('/{id}', [BookingController::class, 'show']);
        Route::put('/{id}', [BookingController::class, 'update']); // control en controlador (owner o admin)
        Route::delete('/{id}', [BookingController::class, 'destroy']); // control en controlador (owner o admin)
    });

    // Mesas
    Route::get('/tables', [TableController::class, 'index']);
});
