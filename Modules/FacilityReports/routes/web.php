<?php

use Modules\FacilityReports\Http\Controllers\Admin\ReportController;
use Modules\FacilityReports\Http\Controllers\Pedagang\LaporanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::middleware('role:pedagang')->prefix('pedagang')->name('pedagang.')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/buat', [LaporanController::class, 'create'])->name('laporan.create');
        Route::post('/laporan', [LaporanController::class, 'store'])->name('laporan.store');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/laporan', [ReportController::class, 'index'])->name('laporan');
        Route::patch('/laporan/{report}', [ReportController::class, 'update'])->name('laporan.update');
    });
});
