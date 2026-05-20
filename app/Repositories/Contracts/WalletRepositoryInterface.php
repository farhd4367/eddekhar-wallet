<?php

namespace App\Repositories\Contracts;

use App\DTOs\CreateWalletDTO;
use App\Enums\WalletType;
use App\Models\Wallet;

interface WalletRepositoryInterface
{
    public function create(CreateWalletDTO $dto): Wallet;

    public function findById(string $id): ?Wallet;

    public function findByIdForUpdate(string $id): ?Wallet;

    public function findByEmployeeAndType(string $employeeId, WalletType $type, string $currency): ?Wallet;

    public function findByEmployee(string $employeeId): array;

    public function updateBalance(string $id, string $balance): void;

    public function updateReservedBalance(string $id, string $reservedBalance): void;
}
