<?php

use Modules\Rental\Http\Controllers\Admin\RequestController;
use Modules\Rental\Http\Controllers\Pedagang\RentalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::middleware('role:pedagang')->prefix('pedagang')->name('pedagang.')->group(function () {
        Route::get('/lapak', [RentalController::class, 'lapak'])->name('lapak');
        Route::get('/pengajuan', [RentalController::class, 'index'])->name('pengajuan');
        Route::post('/pengajuan', [RentalController::class, 'ajukan'])->name('ajukan');
        Route::post('/perpanjangan', [RentalController::class, 'perpanjang'])->name('perpanjang');
        Route::post('/pengajuan/{rentalRequest}/batal', [RentalController::class, 'batal'])->name('batal');
        Route::get('/izin', [RentalController::class, 'izin'])->name('izin');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/pengajuan', [RequestController::class, 'index'])->name('pengajuan');
        Route::post('/pengajuan/{rentalRequest}/setujui', [RequestController::class, 'setujui'])->name('setujui');
        Route::post('/pengajuan/{rentalRequest}/tolak', [RequestController::class, 'tolak'])->name('tolak');
    });
});
