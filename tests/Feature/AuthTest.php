<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role'      => UserRole::Admin,
            'is_active' => true,
            'password'  => Hash::make('Admin@123!'),
        ], $overrides));
    }

    private function makeUser(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role'      => UserRole::User,
            'is_active' => true,
            'password'  => Hash::make('User@123!'),
        ], $overrides));
    }

    public function test_admin_can_login(): void
    {
        $admin = $this->makeAdmin(['email' => 'admin@test.com']);

        $this->postJson('/api/v1/auth/login', [
            'email'    => 'admin@test.com',
            'password' => 'Admin@123!',
        ])->assertStatus(200)
            ->assertJsonStructure(['access_token', 'token_type', 'user', 'abilities'])
            ->assertJsonPath('user.role', 'admin');
    }

    public function test_user_can_login(): void
    {
        $user = $this->makeUser(['email' => 'user@test.com']);

        $this->postJson('/api/v1/auth/login', [
            'email'    => 'user@test.com',
            'password' => 'User@123!',
        ])->assertStatus(200)
            ->assertJsonPath('user.role', 'user');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->makeUser(['email' => 'bad@test.com']);

        $this->postJson('/api/v1/auth/login', [
            'email'    => 'bad@test.com',
            'password' => 'wrong-password',
        ])->assertStatus(422);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->makeUser(['email' => 'inactive@test.com', 'is_active' => false]);

        $this->postJson('/api/v1/auth/login', [
            'email'    => 'inactive@test.com',
            'password' => 'User@123!',
        ])->assertStatus(422);
    }

    public function test_authenticated_user_can_get_own_profile(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_user_can_logout(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/auth/logout')
            ->assertStatus(200)
            ->assertJsonPath('message', 'Logged out successfully.');
    }

    public function test_admin_can_create_user(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/users', [
                'name'                  => 'New User',
                'email'                 => 'new@test.com',
                'password'              => 'Secure@123',
                'password_confirmation' => 'Secure@123',
                'role'                  => 'user',
            ])->assertStatus(201)
                ->assertJsonPath('data.email', 'new@test.com');
    }

    public function test_regular_user_cannot_access_admin_routes(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/admin/users')
            ->assertStatus(403);
    }

    public function test_admin_can_create_user_linked_to_employee(): void
    {
        $admin    = $this->makeAdmin();
        $employee = Employee::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/users', [
                'name'                  => 'Employee User',
                'email'                 => 'emp.user@test.com',
                'password'              => 'Secure@123',
                'password_confirmation' => 'Secure@123',
                'role'                  => 'user',
                'employee_id'           => $employee->id,
            ])->assertStatus(201)
                ->assertJsonPath('data.employee_id', $employee->id);
    }
}
