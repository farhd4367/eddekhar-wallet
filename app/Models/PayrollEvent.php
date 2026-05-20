<?php

namespace App\Models;

use App\Enums\PayrollEventStatus;
use App\Enums\PayrollEventType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollEvent extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_id',
        'event_type',
        'employee_id',
        'payload',
        'status',
        'failure_reason',
        'attempts',
        'max_attempts',
        'scheduled_at',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'event_type'   => PayrollEventType::class,
            'status'       => PayrollEventStatus::class,
            'payload'      => 'array',
            'scheduled_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function canRetry(): bool
    {
        return $this->attempts < $this->max_attempts;
    }
}
