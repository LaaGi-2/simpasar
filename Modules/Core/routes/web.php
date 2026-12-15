<?php

use Modules\Core\Http\Controllers\DashboardController;
use Modules\Core\Http\Controllers\FileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/berkas/ktp/{merchant}', [FileController::class, 'ktp'])->name('berkas.ktp');
    Route::get('/berkas/ttd/{skrd}', [FileController::class, 'ttd'])->name('berkas.ttd');
    Route::get('/berkas/foto/{photo}', [FileController::class, 'foto'])->name('berkas.foto');
});
