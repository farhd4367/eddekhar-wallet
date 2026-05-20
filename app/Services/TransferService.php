<?php

namespace App\Services;

use App\DTOs\TransferDTO;
use App\Enums\TransactionType;
use App\Exceptions\CurrencyMismatchException;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\WalletFrozenException;
use App\Models\TransferRecord;
use App\Repositories\Contracts\TransferRepositoryInterface;
use App\Repositories\Contracts\WalletRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TransferService
{
    public function __construct(
        private readonly WalletRepositoryInterface $walletRepository,
        private readonly TransferRepositoryInterface $transferRepository,
        private readonly LedgerService $ledgerService,
        private readonly IdempotencyService $idempotencyService,
    ) {}

    public function transfer(TransferDTO $dto): TransferRecord
    {
        if ($dto->idempotencyKey) {
            $cached = $this->idempotencyService->check(
                $dto->idempotencyKey,
                'transfer',
                (array) $dto,
            );

            if ($cached !== null) {
                $transfer = $this->transferRepository->findByReference($cached['reference_id']);

                if ($transfer) {
                    return $transfer;
                }
            }

            $this->idempotencyService->begin($dto->idempotencyKey, 'transfer', (array) $dto);
        }

        try {
            $transfer = DB::transaction(function () use ($dto) {
                // Lock both wallets in a consistent order to prevent deadlocks
                $walletIds = [$dto->fromWalletId, $dto->toWalletId];
                sort($walletIds);

                $first  = $this->walletRepository->findByIdForUpdate($walletIds[0]);
                $second = $this->walletRepository->findByIdForUpdate($walletIds[1]);

                $fromWallet = $first->id === $dto->fromWalletId ? $first : $second;
                $toWallet   = $first->id === $dto->toWalletId   ? $first : $second;

                if (!$fromWallet || !$toWallet) {
                    abort(404, 'One or both wallets not found.');
                }

                if (!$fromWallet->isActive()) {
                    throw new WalletFrozenException($fromWallet->id);
                }

                if (!$toWallet->isActive()) {
                    throw new WalletFrozenException($toWallet->id);
                }

                if ($fromWallet->currency !== $toWallet->currency) {
                    throw new CurrencyMismatchException($fromWallet->currency, $toWallet->currency);
                }

                if (!$fromWallet->hasAvailableFunds($dto->amount)) {
                    throw new InsufficientBalanceException(
                        $fromWallet->id,
                        $dto->amount,
                        $fromWallet->available_balance
                    );
                }

                $transferRecord = $this->transferRepository->create($dto);

                $metadata = [
                    'transfer_id'  => $transferRecord->id,
                    'reference_id' => $transferRecord->reference_id,
                ];

                $outTx = $this->ledgerService->debit(
                    wallet:      $fromWallet,
                    amount:      $dto->amount,
                    type:        TransactionType::TransferOut,
                    description: $dto->description ?? "Transfer to wallet {$toWallet->id}",
                    metadata:    array_merge($metadata, $dto->metadata ?? []),
                    referenceId: $transferRecord->reference_id . '-OUT',
                );

                $inTx = $this->ledgerService->credit(
                    wallet:               $toWallet,
                    amount:               $dto->amount,
                    type:                 TransactionType::TransferIn,
                    description:          $dto->description ?? "Transfer from wallet {$fromWallet->id}",
                    metadata:             array_merge($metadata, $dto->metadata ?? []),
                    referenceId:          $transferRecord->reference_id . '-IN',
                    relatedTransactionId: $outTx->id,
                );

                $this->transferRepository->markCompleted($transferRecord->id, $outTx->id, $inTx->id);

                Log::info('Transfer completed', [
                    'transfer_id'    => $transferRecord->id,
                    'reference_id'   => $transferRecord->reference_id,
                    'from_wallet_id' => $dto->fromWalletId,
                    'to_wallet_id'   => $dto->toWalletId,
                    'amount'         => $dto->amount,
                    'currency'       => $dto->currency,
                ]);

                return $transferRecord->fresh();
            });

            if ($dto->idempotencyKey) {
                $this->idempotencyService->complete($dto->idempotencyKey, $transfer->id, [
                    'reference_id' => $transfer->reference_id,
                    'status'       => $transfer->status->value,
                ]);
            }

            return $transfer;
        } catch (\Throwable $e) {
            if ($dto->idempotencyKey) {
                $this->idempotencyService->fail($dto->idempotencyKey);
            }

            throw $e;
        }
    }
}
