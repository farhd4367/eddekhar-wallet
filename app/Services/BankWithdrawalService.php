<?php

namespace App\Services;

use App\DTOs\InitiateWithdrawalDTO;
use App\Enums\BankWithdrawalStatus;
use App\Enums\TransactionType;
use App\Exceptions\WithdrawalNotPendingException;
use App\Jobs\SubmitWithdrawalToBank;
use App\Models\BankWithdrawal;
use App\Repositories\Contracts\BankWithdrawalRepositoryInterface;
use App\Repositories\Contracts\WalletRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BankWithdrawalService
{
    public function __construct(
        private readonly BankWithdrawalRepositoryInterface $withdrawalRepository,
        private readonly WalletRepositoryInterface $walletRepository,
        private readonly LedgerService $ledgerService,
        private readonly IdempotencyService $idempotencyService,
    ) {}

    public function initiateWithdrawal(InitiateWithdrawalDTO $dto): BankWithdrawal
    {
        if ($dto->idempotencyKey) {
            $cached = $this->idempotencyService->check(
                $dto->idempotencyKey,
                'withdrawal',
                (array) $dto,
            );

            if ($cached !== null) {
                $withdrawal = $this->withdrawalRepository->findByReference($cached['reference_id']);
                if ($withdrawal) {
                    return $withdrawal;
                }
            }

            $this->idempotencyService->begin($dto->idempotencyKey, 'withdrawal', (array) $dto);
        }

        try {
            $withdrawal = DB::transaction(function () use ($dto) {
                $wallet = $this->walletRepository->findByIdForUpdate($dto->walletId);

                if (!$wallet) {
                    abort(404, 'Wallet not found.');
                }

                if (!$wallet->isActive()) {
                    abort(422, 'Wallet is not active.');
                }

                if (!$wallet->hasAvailableFunds($dto->amount)) {
                    abort(422, "Insufficient balance. Available: {$wallet->available_balance}, Requested: {$dto->amount}");
                }

                $referenceId = 'WDR-' . strtoupper(Str::random(16));

                $withdrawal = $this->withdrawalRepository->create($dto, $referenceId);

                // Reserve funds immediately so they cannot be double-spent
                $this->ledgerService->reserve(
                    wallet:      $wallet,
                    amount:      $dto->amount,
                    referenceId: $referenceId,
                    metadata:    ['withdrawal_id' => $withdrawal->id],
                );

                $this->withdrawalRepository->markReserved($withdrawal->id);

                Log::info('Withdrawal initiated and funds reserved', [
                    'withdrawal_id' => $withdrawal->id,
                    'wallet_id'     => $dto->walletId,
                    'amount'        => $dto->amount,
                    'currency'      => $dto->currency,
                ]);

                return $withdrawal;
            });

            // Submit to the bank asynchronously
            SubmitWithdrawalToBank::dispatch($withdrawal->id)->onQueue('bank-integration');

            if ($dto->idempotencyKey) {
                $this->idempotencyService->complete($dto->idempotencyKey, $withdrawal->id, [
                    'reference_id' => $withdrawal->reference_id,
                    'status'       => $withdrawal->status->value,
                ]);
            }

            return $withdrawal->fresh();
        } catch (\Throwable $e) {
            if ($dto->idempotencyKey) {
                $this->idempotencyService->fail($dto->idempotencyKey);
            }

            throw $e;
        }
    }

    public function handleCallback(string $bankReference, string $status, array $callbackPayload): void
    {
        $withdrawal = $this->withdrawalRepository->findByBankReference($bankReference);

        if (!$withdrawal) {
            Log::warning('Bank callback received for unknown reference', [
                'bank_reference' => $bankReference,
                'status'         => $status,
            ]);
            return;
        }

        if (in_array($withdrawal->status->value, ['completed', 'failed', 'cancelled'])) {
            Log::info('Duplicate bank callback received — already in terminal state', [
                'withdrawal_id' => $withdrawal->id,
                'status'        => $withdrawal->status->value,
            ]);
            return;
        }

        DB::transaction(function () use ($withdrawal, $status, $callbackPayload) {
            $wallet = $this->walletRepository->findByIdForUpdate($withdrawal->wallet_id);

            if ($status === 'success') {
                // Debit the actual balance and release reservation
                $this->ledgerService->debit(
                    wallet:      $wallet,
                    amount:      (string) $withdrawal->amount,
                    type:        TransactionType::Withdrawal,
                    description: "Bank withdrawal completed — ref {$withdrawal->reference_id}",
                    metadata:    ['withdrawal_id' => $withdrawal->id, 'bank_reference' => $withdrawal->bank_reference],
                    referenceId: $withdrawal->reference_id . '-DEBIT',
                );

                $this->ledgerService->releaseReservation(
                    wallet:      $wallet,
                    amount:      (string) $withdrawal->amount,
                    referenceId: $withdrawal->reference_id,
                );

                $this->withdrawalRepository->markCompleted($withdrawal->id, $callbackPayload);

                Log::info('Withdrawal completed', ['withdrawal_id' => $withdrawal->id]);
            } else {
                // Release the reservation — funds return to available balance
                $this->ledgerService->releaseReservation(
                    wallet:      $wallet,
                    amount:      (string) $withdrawal->amount,
                    referenceId: $withdrawal->reference_id,
                );

                $reason = $callbackPayload['failure_reason'] ?? 'Bank rejected withdrawal';
                $this->withdrawalRepository->markFailed($withdrawal->id, $reason, $callbackPayload);

                Log::warning('Withdrawal failed — funds released', [
                    'withdrawal_id' => $withdrawal->id,
                    'reason'        => $reason,
                ]);
            }
        });
    }

    public function getWithdrawal(string $id): BankWithdrawal
    {
        $withdrawal = $this->withdrawalRepository->findById($id);

        if (!$withdrawal) {
            abort(404, 'Withdrawal not found.');
        }

        return $withdrawal;
    }
}
