<?php

use Modules\Billing\Http\Controllers\Admin\SignatureController;
use Modules\Billing\Http\Controllers\Admin\SkrdController as AdminSkrdController;
use Modules\Billing\Http\Controllers\Pedagang\TagihanController;
use Modules\Billing\Http\Controllers\PermitController;
use Modules\Billing\Http\Controllers\PaymentReturnController;
use Modules\Billing\Http\Controllers\PaymentWebhookController;
use Modules\Billing\Http\Controllers\SkrdController;
use Modules\Billing\Http\Controllers\Super\LedgerController;
use Modules\Billing\Http\Controllers\Super\TariffController;
use Illuminate\Support\Facades\Route;

Route::post('/webhook/midtrans', PaymentWebhookController::class)->name('webhook.midtrans');

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::get('/pembayaran/selesai', PaymentReturnController::class)->name('payment.finish');
    Route::get('/skrd/{skrd}', [SkrdController::class, 'show'])->name('skrd.show');
    Route::match(['get', 'post'], '/skrd/{skrd}/cek-status', [SkrdController::class, 'cekStatus'])->name('skrd.cek');
    Route::get('/skrd/{skrd}/pdf', [SkrdController::class, 'pdf'])->name('skrd.pdf');
    Route::get('/sipt/{permit}/pdf', [PermitController::class, 'pdf'])->name('sipt.pdf');

    Route::middleware('role:pedagang')->prefix('pedagang')->name('pedagang.')->group(function () {
        Route::get('/tagihan', TagihanController::class)->name('tagihan');
        Route::post('/skrd/{skrd}/bayar', [SkrdController::class, 'bayar'])->name('bayar');
        Route::post('/pembayaran/{payment}/simulasi', [SkrdController::class, 'simulasi'])->name('simulasi');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/skrd', [AdminSkrdController::class, 'index'])->name('skrd');
        Route::post('/skrd/{skrd}/batal', [AdminSkrdController::class, 'batalkan'])->name('skrd.batal');
        Route::get('/tanda-tangan', [SignatureController::class, 'edit'])->name('ttd');
        Route::get('/tanda-tangan/preview', [SignatureController::class, 'preview'])->name('ttd.preview');
        Route::post('/tanda-tangan', [SignatureController::class, 'update'])->name('ttd.update');
    });

    Route::middleware('role:super_admin')->prefix('super')->name('super.')->group(function () {
        Route::get('/tarif', [TariffController::class, 'index'])->name('tarif');
        Route::post('/tarif', [TariffController::class, 'store'])->name('tarif.store');
        Route::get('/ledger', [LedgerController::class, 'index'])->name('ledger');
    });
});
