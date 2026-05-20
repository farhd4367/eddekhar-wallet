<?php

namespace App\DTOs;

use App\Enums\UserRole;

final readonly class RegisterUserDTO
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public UserRole $role,
        public ?string $employeeId,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name:       $data['name'],
            email:      $data['email'],
            password:   $data['password'],
            role:       UserRole::from($data['role'] ?? 'user'),
            employeeId: $data['employee_id'] ?? null,
        );
    }
}
