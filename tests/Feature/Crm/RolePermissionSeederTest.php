<?php

use App\Enums\Permission;
use App\Enums\Role as RoleEnum;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('seeds roles with the expected permissions', function () {
    $this->seed(RolePermissionSeeder::class);

    expect(Role::count())->toBe(3);

    $operator = Role::findByName(RoleEnum::Operator->value);
    expect($operator->hasPermissionTo(Permission::ViewDashboard->value))->toBeTrue();
    expect($operator->hasPermissionTo(Permission::ManageUsers->value))->toBeFalse();

    $admin = Role::findByName(RoleEnum::Admin->value);
    expect($admin->permissions()->count())->toBe(count(Permission::cases()));

    $moderator = Role::findByName(RoleEnum::Moderator->value);
    expect($moderator->hasPermissionTo(Permission::ViewReports->value))->toBeTrue();
    expect($moderator->hasPermissionTo(Permission::ViewAudit->value))->toBeFalse();
});
