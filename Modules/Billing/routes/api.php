<?php

use Modules\Billing\Http\Controllers\Admin\SignatureController;
use Modules\Billing\Http\Controllers\Admin\SkrdController as AdminSkrdController;
use Modules\Billing\Http\Controllers\PermitController;
use Modules\Billing\Http\Controllers\QrisWebhookController;
use Modules\Billing\Http\Controllers\SkrdController;
use Modules\Billing\Http\Controllers\Super\LedgerController;
use Modules\Billing\Http\Controllers\Super\TariffController;
use App\Http\Middleware\EnsureApiJson;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureApiJson::class)->prefix('v1')->group(function () {
    Route::post('/webhook/qris', QrisWebhookController::class)->name('webhook.qris');

    Route::middleware(['api.token', 'aktif'])->group(function () {
        Route::get('/skrd/{skrd}', [SkrdController::class, 'show'])->name('skrd.show');
        Route::match(['get', 'post'], '/skrd/{skrd}/status', [SkrdController::class, 'cekStatus'])->name('skrd.status');
        Route::get('/skrd/{skrd}/pdf', [SkrdController::class, 'pdf'])->name('skrd.pdf');
        Route::get('/permits/{permit}/pdf', [PermitController::class, 'pdf'])->name('permits.pdf');

        Route::middleware('role:pedagang')->prefix('merchant')->name('merchant.')->group(function () {
            Route::post('/skrd/{skrd}/payments', [SkrdController::class, 'bayar'])->name('payments.store');
            Route::post('/payments/{payment}/simulate', [SkrdController::class, 'simulasi'])->name('payments.simulate');
        });

        Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/skrd', [AdminSkrdController::class, 'index'])->name('skrd');
            Route::post('/skrd/{skrd}/cancel', [AdminSkrdController::class, 'batalkan'])->name('skrd.cancel');
            Route::get('/signature', [SignatureController::class, 'edit'])->name('signature');
            Route::post('/signature', [SignatureController::class, 'update'])->name('signature.update');
        });

        Route::middleware('role:super_admin')->prefix('super-admin')->name('super-admin.')->group(function () {
            Route::get('/tariffs', [TariffController::class, 'index'])->name('tariffs');
            Route::post('/tariffs', [TariffController::class, 'store'])->name('tariffs.store');
            Route::get('/ledger', [LedgerController::class, 'index'])->name('ledger');
        });
    });
});
