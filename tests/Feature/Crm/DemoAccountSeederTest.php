<?php

use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds demo accounts outside production only', function (string $environment, int $count) {
    $this->seed(RolePermissionSeeder::class);
    app()->detectEnvironment(fn (): string => $environment);

    (new AdminUserSeeder)->run();

    $this->assertDatabaseCount('users', $count);
})->with([
    'local' => ['local', 3],
    'production' => ['production', 0],
]);
