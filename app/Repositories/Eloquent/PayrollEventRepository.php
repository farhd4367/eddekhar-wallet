<?php

namespace App\Repositories\Eloquent;

use App\DTOs\PayrollEventDTO;
use App\Enums\PayrollEventStatus;
use App\Models\PayrollEvent;
use App\Repositories\Contracts\PayrollEventRepositoryInterface;

class PayrollEventRepository implements PayrollEventRepositoryInterface
{
    public function create(PayrollEventDTO $dto): PayrollEvent
    {
        return PayrollEvent::create([
            'event_id'     => $dto->eventId,
            'event_type'   => $dto->eventType,
            'payload'      => $dto->payload,
            'status'       => PayrollEventStatus::Pending,
            'scheduled_at' => $dto->scheduledAt,
        ]);
    }

    public function findByEventId(string $eventId): ?PayrollEvent
    {
        return PayrollEvent::where('event_id', $eventId)->first();
    }

    public function markProcessing(string $id): void
    {
        PayrollEvent::where('id', $id)->update(['status' => PayrollEventStatus::Processing]);
    }

    public function markProcessed(string $id): void
    {
        PayrollEvent::where('id', $id)->update([
            'status'       => PayrollEventStatus::Processed,
            'processed_at' => now(),
        ]);
    }

    public function markFailed(string $id, string $reason): void
    {
        PayrollEvent::where('id', $id)->update([
            'status'         => PayrollEventStatus::Failed,
            'failure_reason' => $reason,
        ]);
    }

    public function markSkipped(string $id, string $reason): void
    {
        PayrollEvent::where('id', $id)->update([
            'status'         => PayrollEventStatus::Skipped,
            'failure_reason' => $reason,
        ]);
    }

    public function incrementAttempts(string $id): void
    {
        PayrollEvent::where('id', $id)->increment('attempts');
    }
}
