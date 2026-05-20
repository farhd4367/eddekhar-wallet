<?php

namespace App\Repositories\Contracts;

use App\DTOs\TransferDTO;
use App\Models\TransferRecord;

interface TransferRepositoryInterface
{
    public function create(TransferDTO $dto): TransferRecord;

    public function findByReference(string $referenceId): ?TransferRecord;

    public function markCompleted(string $id, string $fromTransactionId, string $toTransactionId): void;

    public function markFailed(string $id, string $reason): void;
}
