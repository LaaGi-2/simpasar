<?php

use Modules\Market\Http\Controllers\Admin\SlotController;
use Modules\Market\Http\Controllers\Super\MarketController;
use App\Http\Middleware\EnsureApiJson;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureApiJson::class)->prefix('v1')->group(function () {
    Route::middleware(['api.token', 'aktif'])->group(function () {
        Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/slots', [SlotController::class, 'index'])->name('slots');
            Route::post('/zones', [SlotController::class, 'storeZone'])->name('zones.store');
            Route::post('/slots', [SlotController::class, 'storeSlot'])->name('slots.store');
            Route::patch('/slots/{slot}', [SlotController::class, 'update'])->name('slots.update');
        });

        Route::middleware('role:super_admin')->prefix('super-admin')->name('super-admin.')->group(function () {
            Route::get('/markets', [MarketController::class, 'index'])->name('markets');
            Route::post('/markets', [MarketController::class, 'store'])->name('markets.store');
            Route::patch('/markets/{market}', [MarketController::class, 'update'])->name('markets.update');
            Route::delete('/markets/{market}', [MarketController::class, 'destroy'])->name('markets.destroy');
        });
    });
});
