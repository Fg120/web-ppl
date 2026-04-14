<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\GudangController;
use App\Http\Controllers\MonitoringController;
use Laravel\Fortify\Features;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    // Users CRUD
    Route::resource('users', UserController::class)->except(['show']);
    Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])
        ->name('users.toggle-active');

    // Gudang CRUD
    Route::resource('gudang', GudangController::class)->except(['show']);

    // Monitoring
    Route::get('monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('api/monitoring/logs', [MonitoringController::class, 'getLogData'])->name('monitoring.logs');
    Route::get('api/monitoring/test-alert', [MonitoringController::class, 'getTestAlert'])->name('monitoring.test-alert');
});

require __DIR__.'/settings.php';
