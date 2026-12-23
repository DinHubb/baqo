<?php

use App\Enums\Role as RoleEnum;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(RolePermissionSeeder::class));

it('lets only an admin manage other users', function (RoleEnum $role, bool $allowed) {
    $actor = User::factory()->withRole($role)->create();
    $other = User::factory()->create();

    expect($actor->can('delete', $other))->toBe($allowed);
    expect($actor->can('changeRole', $other))->toBe($allowed);
})->with([
    'admin' => [RoleEnum::Admin, true],
    'moderator' => [RoleEnum::Moderator, false],
    'operator' => [RoleEnum::Operator, false],
]);

it('forbids an admin from managing themselves', function (string $ability) {
    $admin = User::factory()->withRole(RoleEnum::Admin)->create();

    expect($admin->can($ability, $admin))->toBeFalse();
})->with(['delete', 'changeRole']);
