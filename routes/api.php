<?php

use App\Http\Controllers\Api\Admin\MascotaController as AdminMascotaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\PerfilController;
use App\Http\Controllers\Api\SolicitudController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API REST de ADOPTAPETS  (prefijo /api)
|--------------------------------------------------------------------------
| Los endpoints públicos y los de solicitudes mantienen el contrato que usa
| la app móvil. Autenticación con tokens de Laravel Sanctum (Bearer).
*/

// ---- Públicas ----
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/mascotas', [CatalogoController::class, 'index']);
    Route::get('/mascotas/{id}', [CatalogoController::class, 'show'])->whereNumber('id');
});

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/registro', [AuthController::class, 'registro']);
});

// ---- Con sesión (token) ----
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/perfil', [PerfilController::class, 'show']);
    Route::put('/perfil', [PerfilController::class, 'update']);

    Route::get('/solicitudes', [SolicitudController::class, 'index']);
    Route::post('/solicitudes', [SolicitudController::class, 'store']);
    Route::get('/solicitudes/{id}', [SolicitudController::class, 'show'])->whereNumber('id');
    Route::put('/solicitudes/{id}', [SolicitudController::class, 'update'])->whereNumber('id');
    Route::delete('/solicitudes/{id}', [SolicitudController::class, 'destroy'])->whereNumber('id');

    // Gestión de mascotas para el personal (la autorización la decide MascotaPolicy).
    Route::prefix('admin')->group(function () {
        Route::get('/mascotas', [AdminMascotaController::class, 'index']);
        Route::post('/mascotas', [AdminMascotaController::class, 'store']);
        Route::get('/mascotas/{id}', [AdminMascotaController::class, 'show'])->whereNumber('id');
        Route::put('/mascotas/{id}', [AdminMascotaController::class, 'update'])->whereNumber('id');
        Route::delete('/mascotas/{id}', [AdminMascotaController::class, 'destroy'])->whereNumber('id');
    });
});
