<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Enums\UserRole;
use App\Enums\WalletType;
use App\Models\Employee;
use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TransactionHistoryTest extends TestCase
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

    public function test_can_retrieve_paginated_transaction_history(): void
    {
        $admin    = $this->makeAdmin();
        $employee = Employee::factory()->create();
        $wallet   = Wallet::factory()->create(['employee_id' => $employee->id, 'balance' => '0.00']);

        $service = app(WalletService::class);
        for ($i = 0; $i < 5; $i++) {
            $service->credit($wallet->id, '100.00', TransactionType::Credit, "Credit #{$i}");
            $wallet->refresh();
        }

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/admin/wallets/{$wallet->id}/transactions?per_page=3")
            ->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'type', 'amount', 'balance_before', 'balance_after', 'created_at']],
                'meta' => ['current_page', 'per_page', 'total'],
            ]);
    }

    public function test_can_filter_transactions_by_type(): void
    {
        $admin    = $this->makeAdmin();
        $employee = Employee::factory()->create();
        $wallet   = Wallet::factory()->create(['employee_id' => $employee->id, 'balance' => '1000.00']);

        $service = app(WalletService::class);
        $service->credit($wallet->id, '500.00', TransactionType::Credit, 'A credit');
        $wallet->refresh();
        $service->debit($wallet->id, '200.00', TransactionType::Debit, 'A debit');

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/admin/wallets/{$wallet->id}/transactions?type=credit");

        $response->assertStatus(200);
        foreach ($response->json('data') as $tx) {
            $this->assertEquals('credit', $tx['type']);
        }
    }

    public function test_transactions_ordered_newest_first(): void
    {
        $admin    = $this->makeAdmin();
        $employee = Employee::factory()->create();
        $wallet   = Wallet::factory()->create(['employee_id' => $employee->id, 'balance' => '0.00']);

        $service = app(WalletService::class);
        $service->credit($wallet->id, '100.00', TransactionType::Credit, 'First');
        $wallet->refresh();
        $service->credit($wallet->id, '200.00', TransactionType::Credit, 'Second');

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/admin/wallets/{$wallet->id}/transactions");

        $data = $response->json('data');

        $this->assertEquals('200.00', $data[0]['amount']);
        $this->assertEquals('100.00', $data[1]['amount']);
    }
}
