<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class IdempotencyKey extends Model
{
    use HasUuids;

    protected $fillable = [
        'key',
        'resource_type',
        'resource_id',
        'request_hash',
        'response_payload',
        'status',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'request_hash'     => 'array',
            'response_payload' => 'array',
            'expires_at'       => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }
}
