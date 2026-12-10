<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PermintaanController;
use App\Http\Controllers\PermintaanController as WebPermintaanController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/permintaan', [PermintaanController::class, 'index']);
    Route::get('/permintaan/{id}', [PermintaanController::class, 'show'])->whereNumber('id');
    Route::get('/lampiran/{lampiran}/download', [WebPermintaanController::class, 'downloadAttachment'])
        ->whereNumber('lampiran')
        ->name('api.lampiran.download');
});
