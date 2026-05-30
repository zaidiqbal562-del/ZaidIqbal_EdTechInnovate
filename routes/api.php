<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\AdminController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Payment gateway callback (public, protected by token)
Route::post('/payment/callback', [PaymentController::class, 'paymentCallback']);

// Protected routes (require authentication)
Route::middleware(['auth:sanctum'])->group(function () {
    // Auth routes
    Route::get('/auth/profile', [AuthController::class, 'profile']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Wallet routes
    Route::prefix('/wallet')->group(function () {
        Route::get('/balance', [WalletController::class, 'getBalance']);
        Route::post('/add-money', [WalletController::class, 'addMoney']);
        Route::post('/deduct-money', [WalletController::class, 'deductMoney']);
    });

    // Transfer routes
    Route::prefix('/transfer')->group(function () {
        Route::post('/', [TransferController::class, 'transfer']);
    });

    // Transaction routes
    Route::prefix('/transactions')->group(function () {
        Route::get('/history', [TransactionController::class, 'history']);
        Route::get('/summary', [TransactionController::class, 'summary']);
        Route::get('/{referenceId}', [TransactionController::class, 'getByReference']);
    });

    // Payment routes
    Route::prefix('/payment')->group(function () {
        Route::post('/create', [PaymentController::class, 'createPayment']);
        Route::get('/status/{callbackToken}', [PaymentController::class, 'getPaymentStatus']);
    });

    // Admin routes
    Route::prefix('/admin')->middleware('auth:sanctum')->group(function () {
        Route::get('/users', [AdminController::class, 'getAllUsers']);
        Route::get('/wallet-balances', [AdminController::class, 'getWalletBalances']);
        Route::get('/top-spenders', [AdminController::class, 'getTopSpenders']);
        Route::get('/failed-transactions', [AdminController::class, 'getFailedTransactions']);
        Route::get('/platform-balance', [AdminController::class, 'getPlatformBalance']);
        Route::post('/promote-user', [AdminController::class, 'promoteToAdmin']);
    });
});
