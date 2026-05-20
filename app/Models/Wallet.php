<?php

namespace App\Models;

use App\Enums\WalletStatus;
use App\Enums\WalletType;
use App\Support\MoneyMath;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'employee_id',
        'type',
        'currency',
        'balance',
        'reserved_balance',
        'status',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'type'             => WalletType::class,
            'status'           => WalletStatus::class,
            'balance'          => 'decimal:2',
            'reserved_balance' => 'decimal:2',
            'metadata'         => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function bankWithdrawals(): HasMany
    {
        return $this->hasMany(BankWithdrawal::class);
    }

    public function getAvailableBalanceAttribute(): string
    {
        return MoneyMath::sub((string) $this->balance, (string) $this->reserved_balance);
    }

    public function isActive(): bool
    {
        return $this->status === WalletStatus::Active;
    }

    public function hasAvailableFunds(string $amount): bool
    {
        return MoneyMath::greaterThanOrEqual($this->available_balance, $amount);
    }
}
