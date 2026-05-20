<?php

namespace App\Repositories\Eloquent;

use App\DTOs\CreateEmployeeDTO;
use App\Enums\EmployeeStatus;
use App\Models\Employee;
use App\Repositories\Contracts\EmployeeRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class EmployeeRepository implements EmployeeRepositoryInterface
{
    public function create(CreateEmployeeDTO $dto): Employee
    {
        return Employee::create([
            'employee_code' => $this->generateEmployeeCode(),
            'first_name'    => $dto->firstName,
            'last_name'     => $dto->lastName,
            'email'         => $dto->email,
            'phone'         => $dto->phone,
            'department'    => $dto->department,
            'position'      => $dto->position,
            'base_salary'   => $dto->baseSalary,
            'currency'      => $dto->currency,
            'status'        => $dto->status,
            'metadata'      => $dto->metadata,
            'hired_at'      => $dto->hiredAt,
        ]);
    }

    public function findById(string $id): ?Employee
    {
        return Employee::find($id);
    }

    public function findByEmail(string $email): ?Employee
    {
        return Employee::where('email', $email)->first();
    }

    public function updateStatus(string $id, EmployeeStatus $status): Employee
    {
        $employee = Employee::findOrFail($id);
        $employee->update(['status' => $status]);

        return $employee->fresh();
    }

    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = Employee::query();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['department'])) {
            $query->where('department', 'like', "%{$filters['department']}%");
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['sort_by'])) {
            $direction = $filters['sort_direction'] ?? 'asc';
            $query->orderBy($filters['sort_by'], $direction);
        } else {
            $query->orderByDesc('created_at');
        }

        return $query->paginate($perPage);
    }

    public function generateEmployeeCode(): string
    {
        $prefix = 'EMP';
        $latest = Employee::withTrashed()
            ->where('employee_code', 'like', "{$prefix}%")
            ->orderByDesc('employee_code')
            ->value('employee_code');

        if (!$latest) {
            return "{$prefix}00001";
        }

        $number = (int) substr($latest, strlen($prefix));

        return $prefix . str_pad($number + 1, 5, '0', STR_PAD_LEFT);
    }
}
