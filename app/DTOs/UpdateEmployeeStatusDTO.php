<?php

namespace App\DTOs;

use App\Enums\EmployeeStatus;

final readonly class UpdateEmployeeStatusDTO
{
    public function __construct(
        public string $employeeId,
        public EmployeeStatus $status,
        public ?string $reason,
    ) {}

    public static function fromArray(string $employeeId, array $data): self
    {
        return new self(
            employeeId: $employeeId,
            status:     EmployeeStatus::from($data['status']),
            reason:     $data['reason'] ?? null,
        );
    }
}
