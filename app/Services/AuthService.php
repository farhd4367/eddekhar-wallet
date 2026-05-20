<?php

namespace App\Services;

use App\DTOs\LoginDTO;
use App\DTOs\RegisterUserDTO;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function login(LoginDTO $dto): array
    {
        $user = User::where('email', $dto->email)->first();

        if (!$user || !Hash::check($dto->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['Your account has been deactivated. Please contact an administrator.'],
            ]);
        }

        $user->update(['last_login_at' => now()]);

        $abilities = $user->isAdmin() ? ['*'] : ['user:read', 'user:write'];

        $token = $user->createToken($dto->deviceName ?? 'api-client', $abilities);

        Log::info('User login', [
            'user_id' => $user->id,
            'email'   => $user->email,
            'role'    => $user->role->value,
        ]);

        return [
            'user'         => $user,
            'access_token' => $token->plainTextToken,
            'token_type'   => 'Bearer',
            'abilities'    => $abilities,
        ];
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();
        if ($token instanceof \Laravel\Sanctum\PersonalAccessToken) {
            $token->delete();
        }

        Log::info('User logout', ['user_id' => $user->id]);
    }

    public function logoutAllDevices(User $user): void
    {
        $user->tokens()->delete();

        Log::info('User logged out from all devices', ['user_id' => $user->id]);
    }

    public function register(RegisterUserDTO $dto, User $createdBy): User
    {
        if (User::where('email', $dto->email)->exists()) {
            throw ValidationException::withMessages([
                'email' => ['A user with this email already exists.'],
            ]);
        }

        if ($dto->employeeId) {
            $employeeLinked = User::where('employee_id', $dto->employeeId)->exists();

            if ($employeeLinked) {
                throw ValidationException::withMessages([
                    'employee_id' => ['This employee is already linked to another user account.'],
                ]);
            }
        }

        $user = User::create([
            'name'        => $dto->name,
            'email'       => $dto->email,
            'password'    => $dto->password,
            'role'        => $dto->role,
            'employee_id' => $dto->employeeId,
            'is_active'   => true,
        ]);

        Log::info('User registered', [
            'user_id'      => $user->id,
            'email'        => $user->email,
            'role'         => $user->role->value,
            'created_by'   => $createdBy->id,
        ]);

        return $user;
    }
}
