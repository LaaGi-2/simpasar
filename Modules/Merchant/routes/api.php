<?php

use Modules\Merchant\Http\Controllers\Admin\MerchantController;
use App\Http\Middleware\EnsureApiJson;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureApiJson::class)->prefix('v1')->group(function () {
    Route::middleware(['api.token', 'aktif', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/merchants', [MerchantController::class, 'index'])->name('merchants');
        Route::post('/merchants/{merchant}/verification', [MerchantController::class, 'verifikasi'])->name('merchants.verify');
    });
});
