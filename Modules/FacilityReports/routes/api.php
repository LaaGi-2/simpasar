<?php

use Modules\FacilityReports\Http\Controllers\Admin\ReportController;
use Modules\FacilityReports\Http\Controllers\Pedagang\LaporanController;
use App\Http\Middleware\EnsureApiJson;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureApiJson::class)->prefix('v1')->group(function () {
    Route::middleware(['api.token', 'aktif'])->group(function () {
        Route::middleware('role:pedagang')->prefix('merchant')->name('merchant.')->group(function () {
            Route::get('/facility-reports', [LaporanController::class, 'index'])->name('reports');
            Route::post('/facility-reports', [LaporanController::class, 'store'])->name('reports.store');
        });

        Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/facility-reports', [ReportController::class, 'index'])->name('reports');
            Route::patch('/facility-reports/{report}', [ReportController::class, 'update'])->name('reports.update');
        });
    });
});
