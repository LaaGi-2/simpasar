<?php

use Modules\AccountDeletion\Http\Controllers\Admin\DeletionRequestController;
use Modules\AccountDeletion\Http\Controllers\Super\DeletionController;
use App\Http\Middleware\EnsureApiJson;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureApiJson::class)->prefix('v1')->group(function () {
    Route::middleware(['api.token', 'aktif'])->group(function () {
        Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
            Route::post('/merchants/{merchant}/deletion-requests', [DeletionRequestController::class, 'store'])->name('merchants.delete');
        });

        Route::middleware('role:super_admin')->prefix('super-admin')->name('super-admin.')->group(function () {
            Route::get('/deletion-requests', [DeletionController::class, 'index'])->name('deletion-requests');
            Route::post('/deletion-requests/{req}/decision', [DeletionController::class, 'putuskan'])->name('deletion-requests.decide');
        });
    });
});
