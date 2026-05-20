<?php

namespace Database\Factories;

use App\Enums\EmployeeStatus;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        static $seq = 0;
        $seq++;

        return [
            'employee_code' => 'EMP' . str_pad($seq, 5, '0', STR_PAD_LEFT),
            'first_name'    => $this->faker->firstName(),
            'last_name'     => $this->faker->lastName(),
            'email'         => $this->faker->unique()->safeEmail(),
            'phone'         => $this->faker->phoneNumber(),
            'department'    => $this->faker->randomElement(['Engineering', 'Finance', 'HR', 'Sales', 'Operations']),
            'position'      => $this->faker->jobTitle(),
            'status'        => EmployeeStatus::Active,
            'base_salary'   => $this->faker->randomFloat(2, 3000, 30000),
            'currency'      => 'SAR',
            'hired_at'      => $this->faker->dateTimeBetween('-3 years', 'now'),
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => EmployeeStatus::Inactive]);
    }

    public function suspended(): static
    {
        return $this->state(['status' => EmployeeStatus::Suspended]);
    }
}
