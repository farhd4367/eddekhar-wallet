<?php

namespace App\Services;

use App\DTOs\CreateEmployeeDTO;
use App\DTOs\CreateWalletDTO;
use App\DTOs\UpdateEmployeeStatusDTO;
use App\Enums\EmployeeStatus;
use App\Enums\WalletType;
use App\Events\EmployeeCreated;
use App\Events\EmployeeStatusUpdated;
use App\Exceptions\InsufficientBalanceException;
use App\Models\Employee;
use App\Repositories\Contracts\EmployeeRepositoryInterface;
use App\Repositories\Contracts\WalletRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class EmployeeService
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employeeRepository,
        private readonly WalletRepositoryInterface $walletRepository,
    ) {}

    public function createEmployee(CreateEmployeeDTO $dto): Employee
    {
        if ($this->employeeRepository->findByEmail($dto->email)) {
            throw ValidationException::withMessages([
                'email' => ['An employee with this email already exists.'],
            ]);
        }

        return DB::transaction(function () use ($dto) {
            $employee = $this->employeeRepository->create($dto);

            // Provision default salary wallet
            $this->walletRepository->create(new CreateWalletDTO(
                employeeId: $employee->id,
                type:       WalletType::Salary,
                currency:   $dto->currency,
                metadata:   null,
            ));

            Log::info('Employee created', [
                'employee_id'   => $employee->id,
                'employee_code' => $employee->employee_code,
                'email'         => $employee->email,
            ]);

            event(new EmployeeCreated($employee));

            return $employee;
        });
    }

    public function updateStatus(UpdateEmployeeStatusDTO $dto): Employee
    {
        return DB::transaction(function () use ($dto) {
            $employee = $this->employeeRepository->updateStatus($dto->employeeId, $dto->status);

            Log::info('Employee status updated', [
                'employee_id' => $dto->employeeId,
                'status'      => $dto->status->value,
                'reason'      => $dto->reason,
            ]);

            event(new EmployeeStatusUpdated($employee, $dto->status, $dto->reason));

            return $employee;
        });
    }

    public function listEmployees(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->employeeRepository->paginate($filters, $perPage);
    }

    public function getEmployee(string $id): Employee
    {
        $employee = $this->employeeRepository->findById($id);

        if (!$employee) {
            abort(404, 'Employee not found.');
        }

        return $employee;
    }
}
