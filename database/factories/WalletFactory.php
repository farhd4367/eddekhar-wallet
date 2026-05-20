<?php

namespace Database\Factories;

use App\Enums\WalletStatus;
use App\Enums\WalletType;
use App\Models\Employee;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

class WalletFactory extends Factory
{
    protected $model = Wallet::class;

    public function definition(): array
    {
        return [
            'employee_id'      => Employee::factory(),
            'type'             => WalletType::Salary,
            'currency'         => 'SAR',
            'balance'          => '0.00',
            'reserved_balance' => '0.00',
            'status'           => WalletStatus::Active,
        ];
    }

    public function withBalance(string $amount): static
    {
        return $this->state(['balance' => $amount]);
    }

    public function savings(): static
    {
        return $this->state(['type' => WalletType::Savings]);
    }

    public function frozen(): static
    {
        return $this->state(['status' => WalletStatus::Frozen]);
    }
}
