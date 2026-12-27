<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\BalitaController;
use App\Http\Controllers\Api\WilayahDesaController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(
    function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/dashboard', [DashboardController::class, 'index']);

        Route::apiResource('users', UserController::class)->names('api.users');

        Route::get('/balitas/search', [BalitaController::class, 'search'])->name('api.balitas.search');
        Route::apiResource('balitas', BalitaController::class);

        Route::get('/wilayah_desas/search', [WilayahDesaController::class, 'search'])->name('api.wilayah_desas.search');
        Route::apiResource('wilayah_desas', WilayahDesaController::class);
        // Master Data Pasien (route statis /search didaftarkan sebelum route dinamis)
        //  Route::get('/pasiens/search', [PasienController::class, 'search'])->name('api.pasiens.search');
        // Route::get('/pasiens', [PasienController::class, 'index'])->name('api.pasiens.index');
    }

);
