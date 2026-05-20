<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\WalletType;
use App\Models\Employee;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class UserWalletTest extends TestCase
{
    use RefreshDatabase;

    private function makeLinkedUser(string $balance = '5000.00'): array
    {
        $employee = Employee::factory()->create(['currency' => 'SAR']);
        $wallet   = Wallet::factory()->create([
            'employee_id' => $employee->id,
            'type'        => WalletType::Salary,
            'currency'    => 'SAR',
            'balance'     => $balance,
        ]);

        $user = User::factory()->create([
            'role'        => UserRole::User,
            'is_active'   => true,
            'employee_id' => $employee->id,
        ]);

        return compact('user', 'employee', 'wallet');
    }

    public function test_linked_user_can_view_wallet_summary(): void
    {
        ['user' => $user, 'wallet' => $wallet] = $this->makeLinkedUser('3000.00');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/user/wallets')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['employee_id', 'total_wallets', 'summary_by_currency', 'wallets']]);
    }

    public function test_user_without_employee_cannot_access_wallets(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'employee_id' => null]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/user/wallets')
            ->assertStatus(403);
    }

    public function test_user_can_view_own_wallet(): void
    {
        ['user' => $user, 'wallet' => $wallet] = $this->makeLinkedUser('2500.00');

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/user/wallets/{$wallet->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.balance', '2500.00');
    }

    public function test_user_cannot_view_another_users_wallet(): void
    {
        ['user' => $user]     = $this->makeLinkedUser();
        ['wallet' => $other]  = $this->makeLinkedUser();

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/user/wallets/{$other->id}")
            ->assertStatus(403);
    }

    public function test_user_can_view_own_transaction_history(): void
    {
        ['user' => $user, 'wallet' => $wallet] = $this->makeLinkedUser('1000.00');

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/user/wallets/{$wallet->id}/transactions")
            ->assertStatus(200)
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_user_can_transfer_between_own_wallets(): void
    {
        $employee = Employee::factory()->create(['currency' => 'SAR']);
        $salary   = Wallet::factory()->create(['employee_id' => $employee->id, 'type' => WalletType::Salary,  'currency' => 'SAR', 'balance' => '3000.00']);
        $savings  = Wallet::factory()->create(['employee_id' => $employee->id, 'type' => WalletType::Savings, 'currency' => 'SAR', 'balance' => '0.00']);

        $user = User::factory()->create([
            'role'        => UserRole::User,
            'employee_id' => $employee->id,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/user/transfers', [
                'from_wallet_id' => $salary->id,
                'to_wallet_id'   => $savings->id,
                'amount'         => 1000,
                'currency'       => 'SAR',
            ])->assertStatus(201)
                ->assertJsonPath('data.status', 'completed');

        $salary->refresh();
        $savings->refresh();
        $this->assertEquals('2000.00', $salary->balance);
        $this->assertEquals('1000.00', $savings->balance);
    }

    public function test_user_cannot_transfer_to_another_users_wallet(): void
    {
        ['user' => $user,  'wallet' => $myWallet]    = $this->makeLinkedUser('2000.00');
        ['wallet' => $theirWallet]                   = $this->makeLinkedUser();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/user/transfers', [
                'from_wallet_id' => $myWallet->id,
                'to_wallet_id'   => $theirWallet->id,
                'amount'         => 500,
                'currency'       => 'SAR',
            ])->assertStatus(403);
    }

    public function test_user_can_initiate_withdrawal(): void
    {
        Queue::fake();
        ['user' => $user, 'wallet' => $wallet] = $this->makeLinkedUser('5000.00');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/user/wallets/{$wallet->id}/withdrawals", [
                'amount'   => 1000,
                'currency' => 'SAR',
                'bank_account_details' => [
                    'iban'      => 'SA0380000000608010167519',
                    'name'      => 'Test User',
                    'bank_code' => 'RIBL',
                ],
            ])->assertStatus(202)
                ->assertJsonPath('data.status', 'reserved');

        $wallet->refresh();
        $this->assertEquals('1000.00', $wallet->reserved_balance);
    }
}
