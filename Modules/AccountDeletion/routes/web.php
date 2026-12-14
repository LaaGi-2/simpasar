<?php

use Modules\AccountDeletion\Http\Controllers\Admin\DeletionRequestController;
use Modules\AccountDeletion\Http\Controllers\Super\DeletionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::post('/pedagang/{merchant}/hapus', [DeletionRequestController::class, 'store'])->name('hapus');
    });

    Route::middleware('role:super_admin')->prefix('super')->name('super.')->group(function () {
        Route::get('/hapus-akun', [DeletionController::class, 'index'])->name('hapus');
        Route::post('/hapus-akun/{req}', [DeletionController::class, 'putuskan'])->name('hapus.putuskan');
    });
});
