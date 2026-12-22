<?php

namespace Database\Seeders;

use App\Enums\Role as RoleEnum;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed one demo account per role.
     */
    public function run(): void
    {
        foreach (RoleEnum::cases() as $role) {
            $user = User::firstOrCreate(
                ['email' => "{$role->value}@baqo.test"],
                [
                    'name' => ucfirst($role->value),
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );

            $user->syncRoles($role->value);
        }
    }
}
