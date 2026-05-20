<?php

namespace App\Repositories\Contracts;

use App\DTOs\CreateEmployeeDTO;
use App\Enums\EmployeeStatus;
use App\Models\Employee;
use Illuminate\Pagination\LengthAwarePaginator;

interface EmployeeRepositoryInterface
{
    public function create(CreateEmployeeDTO $dto): Employee;

    public function findById(string $id): ?Employee;

    public function findByEmail(string $email): ?Employee;

    public function updateStatus(string $id, EmployeeStatus $status): Employee;

    public function paginate(array $filters, int $perPage): LengthAwarePaginator;

    public function generateEmployeeCode(): string;
}
