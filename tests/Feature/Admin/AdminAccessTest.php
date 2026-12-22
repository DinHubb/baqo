<?php

use App\Enums\Role as RoleEnum;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(RolePermissionSeeder::class));

it('redirects guests from the admin dashboard', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

it('forbids a user without the dashboard permission', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
});

it('allows an admin to open the dashboard', function () {
    $admin = User::factory()->withRole(RoleEnum::Admin)->create();

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
});

it('forbids an operator from a reports placeholder', function () {
    $operator = User::factory()->withRole(RoleEnum::Operator)->create();

    $this->actingAs($operator)->get(route('admin.page', 'reports'))->assertForbidden();
});

it('shows a placeholder the operator may view', function () {
    $operator = User::factory()->withRole(RoleEnum::Operator)->create();

    $this->actingAs($operator)->get(route('admin.page', 'applications'))->assertOk();
});

it('404s an unknown placeholder section', function () {
    $admin = User::factory()->withRole(RoleEnum::Admin)->create();

    $this->actingAs($admin)->get(route('admin.page', 'nope'))->assertNotFound();
});
