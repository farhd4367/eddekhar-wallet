<?php

namespace App\Repositories\Contracts;

use App\DTOs\PayrollEventDTO;
use App\Models\PayrollEvent;

interface PayrollEventRepositoryInterface
{
    public function create(PayrollEventDTO $dto): PayrollEvent;

    public function findByEventId(string $eventId): ?PayrollEvent;

    public function markProcessing(string $id): void;

    public function markProcessed(string $id): void;

    public function markFailed(string $id, string $reason): void;

    public function markSkipped(string $id, string $reason): void;

    public function incrementAttempts(string $id): void;
}
