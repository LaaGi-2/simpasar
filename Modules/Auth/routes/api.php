<?php

use Modules\Auth\Http\Controllers\Api\AuthController as ApiAuthController;
use Modules\Auth\Http\Controllers\Auth\PasswordResetController;
use App\Http\Middleware\EnsureApiJson;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureApiJson::class)->prefix('v1')->group(function () {
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('/register', [ApiAuthController::class, 'register'])->middleware('throttle:10,1')->name('register');
        Route::post('/login', [ApiAuthController::class, 'login'])->name('login');
        Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->name('password.email');
        Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.reset');
        Route::middleware('api.token')->group(function () {
            Route::get('/me', [ApiAuthController::class, 'me'])->name('me');
            Route::put('/update/{id}', [ApiAuthController::class, 'update'])->name('update');
            Route::post('/logout', [ApiAuthController::class, 'logout'])->name('logout');
            Route::post('/logout-all', [ApiAuthController::class, 'logoutAll'])->name('logout-all');
        });
    });
});
