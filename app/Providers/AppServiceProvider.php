<?php

namespace App\Providers;

use App\Repositories\Contracts\BankWithdrawalRepositoryInterface;
use App\Repositories\Contracts\EmployeeRepositoryInterface;
use App\Repositories\Contracts\IdempotencyKeyRepositoryInterface;
use App\Repositories\Contracts\PayrollEventRepositoryInterface;
use App\Repositories\Contracts\TransferRepositoryInterface;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Repositories\Contracts\WalletTransactionRepositoryInterface;
use App\Repositories\Eloquent\BankWithdrawalRepository;
use App\Repositories\Eloquent\EmployeeRepository;
use App\Repositories\Eloquent\IdempotencyKeyRepository;
use App\Repositories\Eloquent\PayrollEventRepository;
use App\Repositories\Eloquent\TransferRepository;
use App\Repositories\Eloquent\WalletRepository;
use App\Repositories\Eloquent\WalletTransactionRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EmployeeRepositoryInterface::class, EmployeeRepository::class);
        $this->app->bind(WalletRepositoryInterface::class, WalletRepository::class);
        $this->app->bind(WalletTransactionRepositoryInterface::class, WalletTransactionRepository::class);
        $this->app->bind(TransferRepositoryInterface::class, TransferRepository::class);
        $this->app->bind(IdempotencyKeyRepositoryInterface::class, IdempotencyKeyRepository::class);
        $this->app->bind(PayrollEventRepositoryInterface::class, PayrollEventRepository::class);
        $this->app->bind(BankWithdrawalRepositoryInterface::class, BankWithdrawalRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
