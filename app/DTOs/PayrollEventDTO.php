<?php

namespace App\DTOs;

use App\Enums\PayrollEventType;

final readonly class PayrollEventDTO
{
    public function __construct(
        public string $eventId,
        public PayrollEventType $eventType,
        public array $payload,
        public ?string $scheduledAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            eventId:     $data['event_id'],
            eventType:   PayrollEventType::from($data['event_type']),
            payload:     $data['payload'],
            scheduledAt: $data['scheduled_at'] ?? null,
        );
    }
}
