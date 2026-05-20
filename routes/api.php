<?php

use App\Http\Controllers\Api\V1\Admin\ApiKeyController;
use App\Http\Controllers\Api\V1\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\BankWithdrawalController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\PayrollController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Controllers\Api\V1\TransferController;
use App\Http\Controllers\Api\V1\User\ProfileController;
use App\Http\Controllers\Api\V1\User\UserTransactionController;
use App\Http\Controllers\Api\V1\User\UserTransferController;
use App\Http\Controllers\Api\V1\User\UserWalletController;
use App\Http\Controllers\Api\V1\User\UserWithdrawalController;
use App\Http\Controllers\Api\V1\WalletController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('v1.')->group(function () {

    // ─── Public ──────────────────────────────────────────────────────────────

    Route::get('/health', HealthController::class)->name('health');

    // ─── Authentication (public) ─────────────────────────────────────────────

    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])->name('login');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout',     [AuthController::class, 'logout'])->name('logout');
            Route::post('/logout-all', [AuthController::class, 'logoutAll'])->name('logout-all');
            Route::get('/me',          [AuthController::class, 'me'])->name('me');
        });
    });

    // ─── Admin routes (Bearer token + admin role) ─────────────────────────────

    Route::prefix('admin')->name('admin.')->middleware(['auth:sanctum', 'role:admin'])->group(function () {

        // User management
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/',                              [AdminUserController::class, 'index'])->name('index');
            Route::post('/',                             [AdminUserController::class, 'store'])->name('store');
            Route::get('/{uuid}',                        [AdminUserController::class, 'show'])->name('show');
            Route::patch('/{uuid}/deactivate',           [AdminUserController::class, 'deactivate'])->name('deactivate');
            Route::patch('/{uuid}/activate',             [AdminUserController::class, 'activate'])->name('activate');
        });

        // API key management
        Route::prefix('api-keys')->name('api-keys.')->group(function () {
            Route::get('/',                  [ApiKeyController::class, 'index'])->name('index');
            Route::post('/',                 [ApiKeyController::class, 'store'])->name('store');
            Route::post('/{uuid}/revoke',    [ApiKeyController::class, 'revoke'])->name('revoke');
            Route::post('/{uuid}/rotate',    [ApiKeyController::class, 'rotate'])->name('rotate');
        });

        // Employee management
        Route::prefix('employees')->name('employees.')->group(function () {
            Route::get('/',                          [EmployeeController::class, 'index'])->name('index');
            Route::post('/',                         [EmployeeController::class, 'store'])->name('store');
            Route::get('/{id}',                      [EmployeeController::class, 'show'])->name('show');
            Route::patch('/{id}/status',             [EmployeeController::class, 'updateStatus'])->name('update-status');
            Route::get('/{employeeId}/wallets',      [WalletController::class, 'index'])->name('wallets.index');
            Route::post('/{employeeId}/wallets',     [WalletController::class, 'store'])->name('wallets.store');
        });

        // Wallet management
        Route::prefix('wallets')->name('wallets.')->group(function () {
            Route::get('/{id}',                          [WalletController::class, 'show'])->name('show');
            Route::get('/{walletId}/transactions',       [TransactionController::class, 'index'])->name('transactions.index');
            Route::post('/{walletId}/withdrawals',       [BankWithdrawalController::class, 'store'])->name('withdrawals.store');
        });

        // Transfers
        Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');

        // Withdrawals
        Route::get('/withdrawals/{id}', [BankWithdrawalController::class, 'show'])->name('withdrawals.show');
    });

    // ─── Authenticated user routes (Bearer token, any role) ──────────────────

    Route::prefix('user')->name('user.')->middleware('auth:sanctum')->group(function () {
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');

        // Wallet dashboard
        Route::get('/wallets',       [UserWalletController::class, 'summary'])->name('wallets.summary');
        Route::get('/wallets/{id}',  [UserWalletController::class, 'show'])->name('wallets.show');

        // Transactions
        Route::get('/wallets/{walletId}/transactions', [UserTransactionController::class, 'index'])->name('transactions.index');

        // Transfers (own wallets only)
        Route::post('/transfers', [UserTransferController::class, 'store'])->name('transfers.store');

        // Withdrawals
        Route::post('/wallets/{walletId}/withdrawals', [UserWithdrawalController::class, 'store'])->name('withdrawals.store');
        Route::get('/withdrawals/{id}',                [UserWithdrawalController::class, 'show'])->name('withdrawals.show');
    });

    // ─── External integrations — HMAC API key protected ──────────────────────

    Route::prefix('webhooks')->name('webhooks.')->middleware('api.key:payroll:write')->group(function () {
        Route::post('/payroll', [PayrollController::class, 'webhook'])->name('payroll');
    });

    Route::prefix('callbacks')->name('callbacks.')->middleware('api.key:bank:callback')->group(function () {
        Route::post('/bank', [BankWithdrawalController::class, 'callback'])->name('bank');
    });
});
