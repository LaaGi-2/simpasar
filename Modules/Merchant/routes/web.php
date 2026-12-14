<?php

use Modules\Merchant\Http\Controllers\Admin\MerchantController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'aktif', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/pedagang', [MerchantController::class, 'index'])->name('pedagang');
    Route::post('/pedagang/{merchant}/verifikasi', [MerchantController::class, 'verifikasi'])->name('verifikasi');
});
