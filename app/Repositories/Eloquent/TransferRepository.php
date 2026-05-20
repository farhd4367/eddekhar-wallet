<?php

namespace App\Repositories\Eloquent;

use App\DTOs\TransferDTO;
use App\Enums\TransferStatus;
use App\Models\TransferRecord;
use App\Repositories\Contracts\TransferRepositoryInterface;

class TransferRepository implements TransferRepositoryInterface
{
    public function create(TransferDTO $dto): TransferRecord
    {
        return TransferRecord::create([
            'reference_id'   => $this->generateReference(),
            'from_wallet_id' => $dto->fromWalletId,
            'to_wallet_id'   => $dto->toWalletId,
            'amount'         => $dto->amount,
            'currency'       => $dto->currency,
            'status'         => TransferStatus::Pending,
            'description'    => $dto->description,
            'metadata'       => $dto->metadata,
        ]);
    }

    public function findByReference(string $referenceId): ?TransferRecord
    {
        return TransferRecord::where('reference_id', $referenceId)->first();
    }

    public function markCompleted(string $id, string $fromTransactionId, string $toTransactionId): void
    {
        TransferRecord::where('id', $id)->update([
            'status'              => TransferStatus::Completed,
            'from_transaction_id' => $fromTransactionId,
            'to_transaction_id'   => $toTransactionId,
        ]);
    }

    public function markFailed(string $id, string $reason): void
    {
        $record = TransferRecord::find($id);
        if (!$record) {
            return;
        }

        $metadata = $record->metadata ?? [];
        $metadata['failure_reason'] = $reason;

        $record->update([
            'status'   => TransferStatus::Failed,
            'metadata' => $metadata,
        ]);
    }

    private function generateReference(): string
    {
        return 'TXF-' . strtoupper(substr(str_replace('-', '', (string) \Str::uuid()), 0, 16));
    }
}
