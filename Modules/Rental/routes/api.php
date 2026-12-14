<?php

use Modules\Rental\Http\Controllers\Admin\RequestController;
use Modules\Rental\Http\Controllers\Pedagang\RentalController;
use App\Http\Middleware\EnsureApiJson;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureApiJson::class)->prefix('v1')->group(function () {
    Route::middleware(['api.token', 'aktif'])->group(function () {
        Route::middleware('role:pedagang')->prefix('merchant')->name('merchant.')->group(function () {
            Route::get('/slots', [RentalController::class, 'lapak'])->name('slots');
            Route::get('/rental-requests', [RentalController::class, 'index'])->name('requests');
            Route::post('/rental-requests', [RentalController::class, 'ajukan'])->name('requests.store');
            Route::post('/rental-requests/renew', [RentalController::class, 'perpanjang'])->name('requests.renew');
            Route::post('/rental-requests/{rentalRequest}/cancel', [RentalController::class, 'batal'])->name('requests.cancel');
            Route::get('/permits', [RentalController::class, 'izin'])->name('permits');
        });

        Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/rental-requests', [RequestController::class, 'index'])->name('requests');
            Route::post('/rental-requests/{rentalRequest}/approve', [RequestController::class, 'setujui'])->name('requests.approve');
            Route::post('/rental-requests/{rentalRequest}/reject', [RequestController::class, 'tolak'])->name('requests.reject');
        });
    });
});
