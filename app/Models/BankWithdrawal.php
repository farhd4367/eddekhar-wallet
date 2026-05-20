<?php

namespace App\Models;

use App\Enums\BankWithdrawalStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankWithdrawal extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'wallet_id',
        'reference_id',
        'bank_reference',
        'amount',
        'currency',
        'status',
        'bank_account_details',
        'callback_payload',
        'failure_reason',
        'attempts',
        'reserved_at',
        'submitted_at',
        'completed_at',
        'failed_at',
        'callback_received_at',
    ];

    protected function casts(): array
    {
        return [
            'status'               => BankWithdrawalStatus::class,
            'amount'               => 'decimal:2',
            'bank_account_details' => 'array',
            'callback_payload'     => 'array',
            'reserved_at'          => 'datetime',
            'submitted_at'         => 'datetime',
            'completed_at'         => 'datetime',
            'failed_at'            => 'datetime',
            'callback_received_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function isPending(): bool
    {
        return $this->status === BankWithdrawalStatus::Pending;
    }

    public function isReserved(): bool
    {
        return $this->status === BankWithdrawalStatus::Reserved;
    }
}
