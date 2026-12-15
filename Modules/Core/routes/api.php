<?php

use Modules\Core\Http\Controllers\DashboardController;
use Modules\Core\Http\Controllers\FileController;
use App\Http\Middleware\EnsureApiJson;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureApiJson::class)->prefix('v1')->group(function () {
    Route::middleware(['api.token', 'aktif'])->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/files/ktp/{merchant}', [FileController::class, 'ktp'])->name('files.ktp');
        Route::get('/files/signatures/{skrd}', [FileController::class, 'ttd'])->name('files.signature');
        Route::get('/files/reports/{photo}', [FileController::class, 'foto'])->name('files.report-photo');
    });
});
