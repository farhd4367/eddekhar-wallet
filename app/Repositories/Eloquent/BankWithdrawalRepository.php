<?php

namespace App\Repositories\Eloquent;

use App\DTOs\InitiateWithdrawalDTO;
use App\Enums\BankWithdrawalStatus;
use App\Models\BankWithdrawal;
use App\Repositories\Contracts\BankWithdrawalRepositoryInterface;

class BankWithdrawalRepository implements BankWithdrawalRepositoryInterface
{
    public function create(InitiateWithdrawalDTO $dto, string $referenceId): BankWithdrawal
    {
        return BankWithdrawal::create([
            'wallet_id'           => $dto->walletId,
            'reference_id'        => $referenceId,
            'amount'              => $dto->amount,
            'currency'            => $dto->currency,
            'status'              => BankWithdrawalStatus::Pending,
            'bank_account_details' => $dto->bankAccountDetails,
        ]);
    }

    public function findById(string $id): ?BankWithdrawal
    {
        return BankWithdrawal::find($id);
    }

    public function findByReference(string $referenceId): ?BankWithdrawal
    {
        return BankWithdrawal::where('reference_id', $referenceId)->first();
    }

    public function findByBankReference(string $bankReference): ?BankWithdrawal
    {
        return BankWithdrawal::where('bank_reference', $bankReference)->first();
    }

    public function markReserved(string $id): void
    {
        BankWithdrawal::where('id', $id)->update([
            'status'      => BankWithdrawalStatus::Reserved,
            'reserved_at' => now(),
        ]);
    }

    public function markSubmitted(string $id, string $bankReference): void
    {
        BankWithdrawal::where('id', $id)->update([
            'status'         => BankWithdrawalStatus::Submitted,
            'bank_reference' => $bankReference,
            'submitted_at'   => now(),
        ]);

        BankWithdrawal::where('id', $id)->increment('attempts');
    }

    public function markCompleted(string $id, array $callbackPayload): void
    {
        BankWithdrawal::where('id', $id)->update([
            'status'               => BankWithdrawalStatus::Completed,
            'callback_payload'     => $callbackPayload,
            'completed_at'         => now(),
            'callback_received_at' => now(),
        ]);
    }

    public function markFailed(string $id, string $reason, array $callbackPayload): void
    {
        BankWithdrawal::where('id', $id)->update([
            'status'               => BankWithdrawalStatus::Failed,
            'failure_reason'       => $reason,
            'callback_payload'     => $callbackPayload,
            'failed_at'            => now(),
            'callback_received_at' => now(),
        ]);
    }

    public function markCancelled(string $id): void
    {
        BankWithdrawal::where('id', $id)->update(['status' => BankWithdrawalStatus::Cancelled]);
    }
}
