<?php

namespace App\Repositories\Contracts;

use App\DTOs\WalletTransactionDTO;
use App\Models\WalletTransaction;
use Illuminate\Pagination\LengthAwarePaginator;

interface WalletTransactionRepositoryInterface
{
    public function create(WalletTransactionDTO $dto, string $balanceBefore, string $balanceAfter): WalletTransaction;

    public function findByReference(string $referenceId): ?WalletTransaction;

    public function paginateByWallet(string $walletId, array $filters, int $perPage): LengthAwarePaginator;
}
