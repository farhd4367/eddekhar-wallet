<?php

namespace App\DTOs;

use App\Enums\EmployeeStatus;

final readonly class CreateEmployeeDTO
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $email,
        public ?string $phone,
        public ?string $department,
        public ?string $position,
        public float $baseSalary,
        public string $currency,
        public EmployeeStatus $status,
        public ?string $hiredAt,
        public ?array $metadata,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            firstName:  $data['first_name'],
            lastName:   $data['last_name'],
            email:      $data['email'],
            phone:      $data['phone'] ?? null,
            department: $data['department'] ?? null,
            position:   $data['position'] ?? null,
            baseSalary: (float) ($data['base_salary'] ?? 0),
            currency:   $data['currency'] ?? 'SAR',
            status:     EmployeeStatus::from($data['status'] ?? 'active'),
            hiredAt:    $data['hired_at'] ?? null,
            metadata:   $data['metadata'] ?? null,
        );
    }
}
