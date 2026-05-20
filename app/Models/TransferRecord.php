<?php

namespace App\Models;

use App\Enums\TransferStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransferRecord extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'reference_id',
        'from_wallet_id',
        'to_wallet_id',
        'amount',
        'currency',
        'status',
        'description',
        'metadata',
        'from_transaction_id',
        'to_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'status'   => TransferStatus::class,
            'amount'   => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function fromWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'from_wallet_id');
    }

    public function toWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'to_wallet_id');
    }
}
