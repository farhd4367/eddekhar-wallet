<?php

namespace App\Services;

use App\DTOs\WalletTransactionDTO;
use App\Enums\TransactionType;
use App\Models\Wallet;
use App\Support\MoneyMath;
use App\Models\WalletTransaction;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Repositories\Contracts\WalletTransactionRepositoryInterface;
use Illuminate\Support\Str;

class LedgerService
{
    public function __construct(
        private readonly WalletRepositoryInterface $walletRepository,
        private readonly WalletTransactionRepositoryInterface $transactionRepository,
    ) {}

    public function credit(
        Wallet $wallet,
        string $amount,
        TransactionType $type,
        string $description,
        ?array $metadata = null,
        ?string $referenceId = null,
        ?string $relatedTransactionId = null,
    ): WalletTransaction {
        $balanceBefore = (string) $wallet->balance;
        $balanceAfter  = MoneyMath::add($balanceBefore, $amount);

        $this->walletRepository->updateBalance($wallet->id, $balanceAfter);

        $dto = new WalletTransactionDTO(
            walletId:              $wallet->id,
            type:                  $type,
            amount:                $amount,
            referenceId:           $referenceId ?? $this->generateReference($type),
            currency:              $wallet->currency,
            description:           $description,
            metadata:              $metadata,
            relatedTransactionId:  $relatedTransactionId,
        );

        return $this->transactionRepository->create($dto, $balanceBefore, $balanceAfter);
    }

    public function debit(
        Wallet $wallet,
        string $amount,
        TransactionType $type,
        string $description,
        ?array $metadata = null,
        ?string $referenceId = null,
        ?string $relatedTransactionId = null,
    ): WalletTransaction {
        $balanceBefore = (string) $wallet->balance;
        $balanceAfter  = MoneyMath::sub($balanceBefore, $amount);

        $this->walletRepository->updateBalance($wallet->id, $balanceAfter);

        $dto = new WalletTransactionDTO(
            walletId:              $wallet->id,
            type:                  $type,
            amount:                $amount,
            referenceId:           $referenceId ?? $this->generateReference($type),
            currency:              $wallet->currency,
            description:           $description,
            metadata:              $metadata,
            relatedTransactionId:  $relatedTransactionId,
        );

        return $this->transactionRepository->create($dto, $balanceBefore, $balanceAfter);
    }

    public function reserve(Wallet $wallet, string $amount, string $referenceId, ?array $metadata = null): WalletTransaction
    {
        $reservedBefore = (string) $wallet->reserved_balance;
        $reservedAfter  = MoneyMath::add($reservedBefore, $amount);

        $this->walletRepository->updateReservedBalance($wallet->id, $reservedAfter);

        $dto = new WalletTransactionDTO(
            walletId:             $wallet->id,
            type:                 TransactionType::Reservation,
            amount:               $amount,
            referenceId:          $referenceId,
            currency:             $wallet->currency,
            description:          'Funds reserved for withdrawal',
            metadata:             $metadata,
            relatedTransactionId: null,
        );

        return $this->transactionRepository->create($dto, (string) $wallet->balance, (string) $wallet->balance);
    }

    public function releaseReservation(Wallet $wallet, string $amount, string $referenceId, ?array $metadata = null): WalletTransaction
    {
        $reservedBefore = (string) $wallet->reserved_balance;
        $reservedAfter  = MoneyMath::sub($reservedBefore, $amount);

        $this->walletRepository->updateReservedBalance($wallet->id, $reservedAfter);

        $dto = new WalletTransactionDTO(
            walletId:             $wallet->id,
            type:                 TransactionType::ReservationRelease,
            amount:               $amount,
            referenceId:          $referenceId . '-RELEASE',
            currency:             $wallet->currency,
            description:          'Reserved funds released',
            metadata:             $metadata,
            relatedTransactionId: null,
        );

        return $this->transactionRepository->create($dto, (string) $wallet->balance, (string) $wallet->balance);
    }

    private function generateReference(TransactionType $type): string
    {
        $prefix = match ($type) {
            TransactionType::Credit          => 'CRD',
            TransactionType::Debit           => 'DBT',
            TransactionType::TransferIn      => 'TFI',
            TransactionType::TransferOut     => 'TFO',
            TransactionType::PayrollDeposit  => 'PRL',
            TransactionType::Withdrawal      => 'WDR',
            TransactionType::Refund          => 'RFD',
            TransactionType::Fee             => 'FEE',
            default                          => 'TXN',
        };

        return $prefix . '-' . strtoupper(Str::random(16));
    }
}
