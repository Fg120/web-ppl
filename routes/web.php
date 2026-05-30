<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\GudangController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\ControlController;
use App\Http\Controllers\DashboardController;
use Laravel\Fortify\Features;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Users CRUD (Owner only)
    Route::middleware('role:owner')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])
            ->name('users.toggle-active');
    });

    // Gudang CRUD
    Route::resource('gudang', GudangController::class)->except(['show', 'destroy']);

    // Monitoring
    Route::get('monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('api/monitoring/logs', [MonitoringController::class, 'getLogData'])->name('monitoring.logs');
    Route::get('api/monitoring/test-alert', [MonitoringController::class, 'getTestAlert'])->name('monitoring.test-alert');
    Route::post('api/monitoring/update-controls', [MonitoringController::class, 'updateControls'])->name('monitoring.update-controls');

    // Kontrol
    Route::get('kontrol', [ControlController::class, 'index'])->name('kontrol.index');

    // ERD
    Route::get('erd', function () {
        return \Inertia\Inertia::render('Erd');
    })->name('erd');
});

require __DIR__.'/settings.php';
