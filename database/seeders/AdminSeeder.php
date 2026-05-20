<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (!User::where('email', 'admin@eddekhar.com')->exists()) {
            User::create([
                'name'      => 'System Administrator',
                'email'     => 'admin@eddekhar.com',
                'password'  => Hash::make('Admin@123!'),
                'role'      => UserRole::Admin,
                'is_active' => true,
            ]);

            $this->command->info('Admin user created: admin@eddekhar.com / Admin@123!');
        }
    }
}
