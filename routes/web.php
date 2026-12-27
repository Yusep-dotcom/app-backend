<?php

use App\Http\Controllers\BalitaController;
use App\Http\Controllers\PasienController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WilayahDesaController;
use Illuminate\Support\Facades\Route;

Route::resource('users', UserController::class);
Route::resource('products', ProductController::class);
Route::resource('pasiens', PasienController::class);

Route::inertia('/', 'welcome')->name('home');
Route::get('/sib', function () {
    return 'ini mah kelas b';
});
Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::resource('wilayah-desas', WilayahDesaController::class);
    Route::resource('balitas', BalitaController::class);
});

require __DIR__ . '/settings.php';
