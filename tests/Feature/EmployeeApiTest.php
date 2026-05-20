<?php

namespace Tests\Feature;

use App\Enums\EmployeeStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeApiTest extends TestCase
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

    public function test_can_create_employee(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/employees', [
                'first_name'  => 'Ali',
                'last_name'   => 'Hassan',
                'email'       => 'ali@example.com',
                'base_salary' => 12000,
                'currency'    => 'SAR',
                'department'  => 'Engineering',
            ])->assertStatus(201)
                ->assertJsonPath('data.email', 'ali@example.com')
                ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('employees', ['email' => 'ali@example.com']);
        $this->assertDatabaseHas('wallets', ['type' => 'salary', 'currency' => 'SAR']);
    }

    public function test_cannot_create_employee_with_duplicate_email(): void
    {
        $admin = $this->makeAdmin();
        Employee::factory()->create(['email' => 'duplicate@example.com']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/employees', [
                'first_name'  => 'Test',
                'last_name'   => 'User',
                'email'       => 'duplicate@example.com',
                'base_salary' => 5000,
                'currency'    => 'SAR',
                'department'  => 'HR',
            ])->assertStatus(422);
    }

    public function test_can_list_employees_with_pagination(): void
    {
        $admin = $this->makeAdmin();
        Employee::factory()->count(5)->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/employees?per_page=3')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [['id', 'employee_code', 'email', 'status']],
                'meta' => ['current_page', 'total', 'per_page'],
            ]);
    }

    public function test_can_filter_employees_by_status(): void
    {
        $admin = $this->makeAdmin();
        Employee::factory()->count(3)->create(['status' => EmployeeStatus::Active]);
        Employee::factory()->count(2)->create(['status' => EmployeeStatus::Inactive]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/employees?status=active');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(3, $data);
    }

    public function test_can_update_employee_status(): void
    {
        $admin    = $this->makeAdmin();
        $employee = Employee::factory()->create(['status' => EmployeeStatus::Active]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/employees/{$employee->id}/status", [
                'status' => 'suspended',
                'reason' => 'Policy violation',
            ])->assertStatus(200)
                ->assertJsonPath('data.status', 'suspended');

        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'status' => 'suspended']);
    }

    public function test_get_employee_returns_wallets(): void
    {
        $admin    = $this->makeAdmin();
        $employee = Employee::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/admin/employees/{$employee->id}")
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['id', 'wallets']]);
    }

    public function test_get_nonexistent_employee_returns_404(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/employees/00000000-0000-0000-0000-000000000000')
            ->assertStatus(404);
    }
}
