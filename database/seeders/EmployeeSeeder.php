<?php

namespace Database\Seeders;

use App\DTOs\CreateEmployeeDTO;
use App\DTOs\CreateWalletDTO;
use App\Enums\EmployeeStatus;
use App\Enums\WalletType;
use App\Models\Employee;
use App\Models\Wallet;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Repositories\Eloquent\EmployeeRepository;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $employeeRepo = app(EmployeeRepository::class);
        $walletRepo   = app(WalletRepositoryInterface::class);

        $employees = [
            [
                'first_name'  => 'Ahmed',
                'last_name'   => 'Al-Rashid',
                'email'       => 'ahmed@eddekhar.com',
                'department'  => 'Engineering',
                'position'    => 'Senior Engineer',
                'base_salary' => 15000.00,
                'currency'    => 'SAR',
                'status'      => 'active',
            ],
            [
                'first_name'  => 'Sara',
                'last_name'   => 'Mohammed',
                'email'       => 'sara@eddekhar.com',
                'department'  => 'Finance',
                'position'    => 'Finance Manager',
                'base_salary' => 18000.00,
                'currency'    => 'SAR',
                'status'      => 'active',
            ],
            [
                'first_name'  => 'Khalid',
                'last_name'   => 'Al-Otaibi',
                'email'       => 'khalid@eddekhar.com',
                'department'  => 'HR',
                'position'    => 'HR Specialist',
                'base_salary' => 10000.00,
                'currency'    => 'SAR',
                'status'      => 'active',
            ],
        ];

        foreach ($employees as $data) {
            if (Employee::where('email', $data['email'])->exists()) {
                continue;
            }

            $dto      = CreateEmployeeDTO::fromArray($data);
            $employee = $employeeRepo->create($dto);

            // Provision salary wallet with seed balance
            $salaryWallet = $walletRepo->create(new CreateWalletDTO(
                employeeId: $employee->id,
                type:       WalletType::Salary,
                currency:   'SAR',
                metadata:   null,
            ));

            $walletRepo->updateBalance($salaryWallet->id, '5000.00');

            // Provision savings wallet
            $walletRepo->create(new CreateWalletDTO(
                employeeId: $employee->id,
                type:       WalletType::Savings,
                currency:   'SAR',
                metadata:   null,
            ));

            $this->command->info("Seeded employee: {$employee->full_name} [{$employee->employee_code}]");
        }
    }
}
