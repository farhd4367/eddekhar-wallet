<?php

namespace App\Repositories\Eloquent;

use App\DTOs\CreateWalletDTO;
use App\Enums\WalletType;
use App\Models\Wallet;
use App\Repositories\Contracts\WalletRepositoryInterface;

class WalletRepository implements WalletRepositoryInterface
{
    public function create(CreateWalletDTO $dto): Wallet
    {
        return Wallet::create([
            'employee_id'     => $dto->employeeId,
            'type'            => $dto->type,
            'currency'        => $dto->currency,
            'balance'         => '0.00',
            'reserved_balance' => '0.00',
            'status'          => 'active',
            'metadata'        => $dto->metadata,
        ]);
    }

    public function findById(string $id): ?Wallet
    {
        return Wallet::find($id);
    }

    public function findByIdForUpdate(string $id): ?Wallet
    {
        return Wallet::lockForUpdate()->find($id);
    }

    public function findByEmployeeAndType(string $employeeId, WalletType $type, string $currency): ?Wallet
    {
        return Wallet::where('employee_id', $employeeId)
            ->where('type', $type)
            ->where('currency', $currency)
            ->first();
    }

    public function findByEmployee(string $employeeId): array
    {
        return Wallet::where('employee_id', $employeeId)->get()->all();
    }

    public function updateBalance(string $id, string $balance): void
    {
        Wallet::where('id', $id)->update(['balance' => $balance]);
    }

    public function updateReservedBalance(string $id, string $reservedBalance): void
    {
        Wallet::where('id', $id)->update(['reserved_balance' => $reservedBalance]);
    }
}
