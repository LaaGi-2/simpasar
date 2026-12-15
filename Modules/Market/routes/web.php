<?php

use Modules\Market\Http\Controllers\Admin\SlotController;
use Modules\Market\Http\Controllers\Super\MarketController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/lapak', [SlotController::class, 'index'])->name('slot');
        Route::post('/zona', [SlotController::class, 'storeZone'])->name('zona.store');
        Route::post('/lapak', [SlotController::class, 'storeSlot'])->name('slot.store');
        Route::patch('/lapak/{slot}', [SlotController::class, 'update'])->name('slot.update');
    });

    Route::middleware('role:super_admin')->prefix('super')->name('super.')->group(function () {
        Route::get('/pasar', [MarketController::class, 'index'])->name('pasar');
        Route::post('/pasar', [MarketController::class, 'store'])->name('pasar.store');
        Route::put('/pasar/{market}', [MarketController::class, 'update'])->name('pasar.update');
    });
});
