<?php

namespace Database\Seeders;

use App\DTOs\CreateEmployeeDTO;
use App\DTOs\CreateWalletDTO;
use App\Enums\UserRole;
use App\Enums\WalletType;
use App\Models\Employee;
use App\Models\User;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Repositories\Eloquent\EmployeeRepository;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $employeeRepo = app(EmployeeRepository::class);
        $walletRepo   = app(WalletRepositoryInterface::class);

        $users = [
            [
                'name'       => 'Ahmed Al-Rashid',
                'email'      => 'ahmed.user@eddekhar.com',
                'password'   => 'User@123!',
                'employee'   => [
                    'first_name'  => 'Ahmed',
                    'last_name'   => 'Al-Rashid',
                    'email'       => 'ahmed@eddekhar.com',
                    'department'  => 'Engineering',
                    'position'    => 'Senior Engineer',
                    'base_salary' => 15000.00,
                    'currency'    => 'SAR',
                    'status'      => 'active',
                ],
            ],
            [
                'name'       => 'Sara Mohammed',
                'email'      => 'sara.user@eddekhar.com',
                'password'   => 'User@123!',
                'employee'   => [
                    'first_name'  => 'Sara',
                    'last_name'   => 'Mohammed',
                    'email'       => 'sara@eddekhar.com',
                    'department'  => 'Finance',
                    'position'    => 'Finance Manager',
                    'base_salary' => 18000.00,
                    'currency'    => 'SAR',
                    'status'      => 'active',
                ],
            ],
        ];

        foreach ($users as $userData) {
            if (User::where('email', $userData['email'])->exists()) {
                continue;
            }

            // Create or find employee
            $employee = Employee::where('email', $userData['employee']['email'])->first();

            if (!$employee) {
                $employee = $employeeRepo->create(CreateEmployeeDTO::fromArray($userData['employee']));

                $salaryWallet = $walletRepo->create(new CreateWalletDTO(
                    employeeId: $employee->id,
                    type:       WalletType::Salary,
                    currency:   'SAR',
                    metadata:   null,
                ));
                $walletRepo->updateBalance($salaryWallet->id, '8000.00');

                $walletRepo->create(new CreateWalletDTO(
                    employeeId: $employee->id,
                    type:       WalletType::Savings,
                    currency:   'SAR',
                    metadata:   null,
                ));
            }

            User::create([
                'name'        => $userData['name'],
                'email'       => $userData['email'],
                'password'    => Hash::make($userData['password']),
                'role'        => UserRole::User,
                'employee_id' => $employee->id,
                'is_active'   => true,
            ]);

            $this->command->info("Seeded user: {$userData['email']}");
        }
    }
}
