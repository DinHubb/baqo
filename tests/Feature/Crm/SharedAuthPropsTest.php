<?php

use App\Enums\Role as RoleEnum;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shares roles and permissions for the authenticated user', function () {
    $this->seed(RolePermissionSeeder::class);

    $user = User::factory()->withRole(RoleEnum::Operator)->create();

    $this->actingAs($user)
        ->get(route('crm.dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('auth.user.roles', fn ($roles) => $roles->contains('operator'))
            ->where('auth.user.permissions', fn ($permissions) => $permissions->contains('view dashboard')
                && ! $permissions->contains('manage users'))
            ->missing('auth.user.two_factor_confirmed_at')
            ->missing('auth.user.email_verified_at'));
});
