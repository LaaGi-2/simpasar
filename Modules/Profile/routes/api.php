<?php

use Modules\Profile\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureApiJson;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureApiJson::class)->prefix('v1')->middleware(['api.token', 'aktif'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'sandi'])->name('profile.password');
});
