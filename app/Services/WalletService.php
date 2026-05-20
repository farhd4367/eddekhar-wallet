<?php

namespace App\Services;

use App\DTOs\CreateWalletDTO;
use App\Enums\TransactionType;
use App\Enums\WalletType;
use App\Support\MoneyMath;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\WalletFrozenException;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Repositories\Contracts\WalletRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletService
{
    public function __construct(
        private readonly WalletRepositoryInterface $walletRepository,
        private readonly LedgerService $ledgerService,
    ) {}

    public function createWallet(CreateWalletDTO $dto): Wallet
    {
        $existing = $this->walletRepository->findByEmployeeAndType(
            $dto->employeeId,
            $dto->type,
            $dto->currency
        );

        if ($existing) {
            throw ValidationException::withMessages([
                'type' => ["A {$dto->type->value} wallet in {$dto->currency} already exists for this employee."],
            ]);
        }

        return $this->walletRepository->create($dto);
    }

    public function getWallet(string $walletId): Wallet
    {
        $wallet = $this->walletRepository->findById($walletId);

        if (!$wallet) {
            abort(404, 'Wallet not found.');
        }

        return $wallet;
    }

    public function getEmployeeWallets(string $employeeId): array
    {
        return $this->walletRepository->findByEmployee($employeeId);
    }

    public function credit(
        string $walletId,
        string $amount,
        TransactionType $type,
        string $description,
        ?array $metadata = null,
        ?string $referenceId = null,
    ): WalletTransaction {
        return DB::transaction(function () use ($walletId, $amount, $type, $description, $metadata, $referenceId) {
            $wallet = $this->walletRepository->findByIdForUpdate($walletId);

            if (!$wallet) {
                abort(404, 'Wallet not found.');
            }

            $this->assertWalletOperable($wallet);

            return $this->ledgerService->credit(
                wallet:      $wallet,
                amount:      $amount,
                type:        $type,
                description: $description,
                metadata:    $metadata,
                referenceId: $referenceId,
            );
        });
    }

    public function debit(
        string $walletId,
        string $amount,
        TransactionType $type,
        string $description,
        ?array $metadata = null,
        ?string $referenceId = null,
    ): WalletTransaction {
        return DB::transaction(function () use ($walletId, $amount, $type, $description, $metadata, $referenceId) {
            $wallet = $this->walletRepository->findByIdForUpdate($walletId);

            if (!$wallet) {
                abort(404, 'Wallet not found.');
            }

            $this->assertWalletOperable($wallet);
            $this->assertSufficientBalance($wallet, $amount);

            return $this->ledgerService->debit(
                wallet:      $wallet,
                amount:      $amount,
                type:        $type,
                description: $description,
                metadata:    $metadata,
                referenceId: $referenceId,
            );
        });
    }

    private function assertWalletOperable(Wallet $wallet): void
    {
        if (!$wallet->isActive()) {
            throw new WalletFrozenException($wallet->id);
        }
    }

    private function assertSufficientBalance(Wallet $wallet, string $amount): void
    {
        if (!$wallet->hasAvailableFunds($amount)) {
            throw new InsufficientBalanceException(
                $wallet->id,
                $amount,
                $wallet->available_balance
            );
        }
    }
}
