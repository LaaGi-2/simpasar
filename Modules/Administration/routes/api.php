<?php

use Modules\Administration\Http\Controllers\Super\AdminUserController;
use Modules\Administration\Http\Controllers\Super\AuditController;
use App\Http\Middleware\EnsureApiJson;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureApiJson::class)->prefix('v1')->group(function () {
    Route::middleware(['api.token', 'aktif', 'role:super_admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
        Route::get('/admins', [AdminUserController::class, 'index'])->name('admins');
        Route::post('/admins', [AdminUserController::class, 'store'])->name('admins.store');
        Route::get('/audit-logs', [AuditController::class, 'index'])->name('audit-logs');
    });
});
