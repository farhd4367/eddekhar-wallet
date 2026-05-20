<?php

namespace App\Repositories\Contracts;

use App\DTOs\InitiateWithdrawalDTO;
use App\Models\BankWithdrawal;

interface BankWithdrawalRepositoryInterface
{
    public function create(InitiateWithdrawalDTO $dto, string $referenceId): BankWithdrawal;

    public function findById(string $id): ?BankWithdrawal;

    public function findByReference(string $referenceId): ?BankWithdrawal;

    public function findByBankReference(string $bankReference): ?BankWithdrawal;

    public function markReserved(string $id): void;

    public function markSubmitted(string $id, string $bankReference): void;

    public function markCompleted(string $id, array $callbackPayload): void;

    public function markFailed(string $id, string $reason, array $callbackPayload): void;

    public function markCancelled(string $id): void;
}
