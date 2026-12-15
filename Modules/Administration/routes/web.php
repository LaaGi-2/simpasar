<?php

use Modules\Administration\Http\Controllers\Super\AdminUserController;
use Modules\Administration\Http\Controllers\Super\AuditController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'aktif', 'role:super_admin'])->prefix('super')->name('super.')->group(function () {
    Route::get('/admin', [AdminUserController::class, 'index'])->name('admin');
    Route::post('/admin', [AdminUserController::class, 'store'])->name('admin.store');
    Route::get('/audit', [AuditController::class, 'index'])->name('audit');
});
