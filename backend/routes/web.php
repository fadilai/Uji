<?php

use App\Http\Controllers\Admin\PerangkatDaerahController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PermintaanController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('admin')
    ->middleware(['auth', 'peran:admin'])
    ->group(function () {
        Route::resource('pengguna', UserController::class)
            ->parameters(['pengguna' => 'user'])
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
            ->names('admin.users');
        Route::resource('perangkat-daerah', PerangkatDaerahController::class)
            ->parameters(['perangkat-daerah' => 'perangkat_daerah'])
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
            ->names('admin.perangkat-daerah');
    });

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
        ->middleware('peran:admin')
        ->name('dashboard.admin');
    Route::get('/developer/dashboard', [DashboardController::class, 'developer'])
        ->middleware('peran:developer')
        ->name('dashboard.developer');
    Route::get('/operator/dashboard', [DashboardController::class, 'operator'])
        ->middleware('peran:operator')
        ->name('dashboard.operator');

    Route::middleware('peran:admin,developer,operator')->group(function () {
        Route::get('/permintaan', [PermintaanController::class, 'index'])
            ->name('permintaan.index');
        Route::get('/permintaan/data', [PermintaanController::class, 'data'])
            ->name('permintaan.data');

        Route::get('/permintaan/create', [PermintaanController::class, 'create'])
            ->name('permintaan.create');
        Route::post('/permintaan', [PermintaanController::class, 'store'])
            ->name('permintaan.store');
        Route::get('/permintaan/{permintaan}/edit', [PermintaanController::class, 'edit'])
            ->whereNumber('permintaan')
            ->name('permintaan.edit');
        Route::put('/permintaan/{permintaan}', [PermintaanController::class, 'update'])
            ->whereNumber('permintaan')
            ->name('permintaan.update');
        Route::delete('/permintaan/{permintaan}', [PermintaanController::class, 'destroy'])
            ->whereNumber('permintaan')
            ->name('permintaan.destroy');
        Route::patch('/permintaan/{permintaan}/verifikasi', [PermintaanController::class, 'verify'])
            ->whereNumber('permintaan')
            ->name('permintaan.verify');
        Route::patch('/permintaan/{permintaan}/tolak', [PermintaanController::class, 'reject'])
            ->whereNumber('permintaan')
            ->name('permintaan.reject');
        Route::patch('/permintaan/{permintaan}/setujui', [PermintaanController::class, 'approve'])
            ->whereNumber('permintaan')
            ->name('permintaan.approve');
        Route::patch('/permintaan/{permintaan}/mulai', [PermintaanController::class, 'startWork'])
            ->whereNumber('permintaan')
            ->name('permintaan.start-work');
        Route::post('/permintaan/{permintaan}/progres', [PermintaanController::class, 'addProgress'])
            ->whereNumber('permintaan')
            ->name('permintaan.progress');
        Route::patch('/permintaan/{permintaan}/selesai', [PermintaanController::class, 'complete'])
            ->whereNumber('permintaan')
            ->name('permintaan.complete');

        Route::get('/lampiran/{lampiran}/download', [PermintaanController::class, 'downloadAttachment'])
            ->whereNumber('lampiran')
            ->name('lampiran.download');

        Route::get('/permintaan/{permintaan}', [PermintaanController::class, 'show'])
            ->whereNumber('permintaan')
            ->name('permintaan.show');
    });
});
