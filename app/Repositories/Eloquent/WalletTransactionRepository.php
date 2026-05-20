<?php

namespace App\Repositories\Eloquent;

use App\DTOs\WalletTransactionDTO;
use App\Enums\TransactionStatus;
use App\Models\WalletTransaction;
use App\Repositories\Contracts\WalletTransactionRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class WalletTransactionRepository implements WalletTransactionRepositoryInterface
{
    public function create(WalletTransactionDTO $dto, string $balanceBefore, string $balanceAfter): WalletTransaction
    {
        return WalletTransaction::create([
            'wallet_id'              => $dto->walletId,
            'reference_id'           => $dto->referenceId,
            'type'                   => $dto->type,
            'amount'                 => $dto->amount,
            'balance_before'         => $balanceBefore,
            'balance_after'          => $balanceAfter,
            'currency'               => $dto->currency,
            'description'            => $dto->description,
            'metadata'               => $dto->metadata,
            'status'                 => TransactionStatus::Completed,
            'related_transaction_id' => $dto->relatedTransactionId,
        ]);
    }

    public function findByReference(string $referenceId): ?WalletTransaction
    {
        return WalletTransaction::where('reference_id', $referenceId)->first();
    }

    public function paginateByWallet(string $walletId, array $filters, int $perPage): LengthAwarePaginator
    {
        $query = WalletTransaction::where('wallet_id', $walletId);

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }
}
