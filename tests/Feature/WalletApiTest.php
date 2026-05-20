<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\WalletType;
use App\Models\Employee;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WalletApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->create([
            'role'      => UserRole::Admin,
            'is_active' => true,
            'password'  => Hash::make('Admin@123!'),
        ]);
    }

    public function test_can_list_employee_wallets(): void
    {
        $admin    = $this->makeAdmin();
        $employee = Employee::factory()->create();
        Wallet::factory()->create(['employee_id' => $employee->id, 'type' => WalletType::Salary]);
        Wallet::factory()->create(['employee_id' => $employee->id, 'type' => WalletType::Savings]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/admin/employees/{$employee->id}/wallets")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_can_create_savings_wallet(): void
    {
        $admin    = $this->makeAdmin();
        $employee = Employee::factory()->create();
        Wallet::factory()->create(['employee_id' => $employee->id, 'type' => WalletType::Salary, 'currency' => 'SAR']);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/employees/{$employee->id}/wallets", [
                'type'     => 'savings',
                'currency' => 'SAR',
            ])->assertStatus(201)
                ->assertJsonPath('data.type', 'savings');
    }

    public function test_cannot_create_duplicate_wallet_type(): void
    {
        $admin    = $this->makeAdmin();
        $employee = Employee::factory()->create();
        Wallet::factory()->create(['employee_id' => $employee->id, 'type' => WalletType::Salary, 'currency' => 'SAR']);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/employees/{$employee->id}/wallets", [
                'type'     => 'salary',
                'currency' => 'SAR',
            ])->assertStatus(422);
    }

    public function test_wallet_shows_available_balance(): void
    {
        $admin    = $this->makeAdmin();
        $employee = Employee::factory()->create();
        $wallet   = Wallet::factory()->create([
            'employee_id'      => $employee->id,
            'balance'          => '3000.00',
            'reserved_balance' => '500.00',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/admin/wallets/{$wallet->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.balance', '3000.00')
            ->assertJsonPath('data.reserved_balance', '500.00')
            ->assertJsonPath('data.available_balance', '2500.00');
    }

    public function test_transfer_api_debits_and_credits_correctly(): void
    {
        $admin = $this->makeAdmin();
        $emp1  = Employee::factory()->create(['currency' => 'SAR']);
        $emp2  = Employee::factory()->create(['currency' => 'SAR']);

        $from = Wallet::factory()->create(['employee_id' => $emp1->id, 'balance' => '10000.00', 'currency' => 'SAR']);
        $to   = Wallet::factory()->create(['employee_id' => $emp2->id, 'balance' => '0.00', 'currency' => 'SAR']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/transfers', [
                'from_wallet_id' => $from->id,
                'to_wallet_id'   => $to->id,
                'amount'         => 2500,
                'currency'       => 'SAR',
            ])->assertStatus(201)
                ->assertJsonPath('data.status', 'completed');

        $from->refresh();
        $to->refresh();

        $this->assertEquals('7500.00', $from->balance);
        $this->assertEquals('2500.00', $to->balance);
    }
}
