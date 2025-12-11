<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// API Version 1
Route::prefix('v1')->group(function () {
    
    // Public routes (no authentication required)
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
        Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
    });

    // Protected routes (authentication required)
    Route::middleware('auth:api')->group(function () {
        
        // Authentication routes
        Route::prefix('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
            Route::post('/refresh', [AuthController::class, 'refresh'])->name('auth.refresh');
            Route::get('/me', [AuthController::class, 'me'])->name('auth.me');
        });

        // Order routes
        Route::prefix('orders')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->name('orders.index');
            Route::post('/', [OrderController::class, 'store'])->name('orders.store');
            Route::get('/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::put('/{order}', [OrderController::class, 'update'])->name('orders.update');
            Route::delete('/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
            Route::post('/{order}/confirm', [OrderController::class, 'confirm'])->name('orders.confirm');
            Route::post('/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
            Route::get('/{order}/payments', [PaymentController::class, 'forOrder'])->name('orders.payments');
        });

        // Payment routes
        Route::prefix('payments')->group(function () {
            Route::get('/', [PaymentController::class, 'index'])->name('payments.index');
            Route::post('/process', [PaymentController::class, 'process'])->name('payments.process');
            Route::get('/methods', [PaymentController::class, 'methods'])->name('payments.methods');
            Route::get('/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        });
    });
});
