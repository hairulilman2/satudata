<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\OrganisasiController;
use App\Http\Controllers\PortalDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dataset', [DatasetController::class, 'index'])->name('dataset');
Route::get('/organisasi', [OrganisasiController::class, 'index'])->name('organisasi');

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');

Route::middleware('auth')->group(function (): void {
    Route::get('/admin/dashboard', [PortalDashboardController::class, 'admin'])
        ->middleware('role:admin')
        ->name('admin.dashboard');

    Route::get('/operator/dashboard', [PortalDashboardController::class, 'operator'])
        ->middleware('role:operator')
        ->name('operator.dashboard');
});
