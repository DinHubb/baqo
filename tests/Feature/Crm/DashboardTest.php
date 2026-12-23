<?php

use App\Enums\ApplicationStatus;
use App\Enums\Permission;
use App\Enums\Role as RoleEnum;
use App\Models\Application;
use App\Models\Callback;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    foreach ([ApplicationStatus::New, ApplicationStatus::New, ApplicationStatus::Farewell, ApplicationStatus::Completed, ApplicationStatus::Cancelled] as $status) {
        Application::factory()->status($status)->create();
    }
    Callback::factory()->create();
    Callback::factory()->handled()->create();
});

it('counts the applications and callbacks that need attention', function () {
    $this->actingAs(User::factory()->withRole(RoleEnum::Operator)->create())
        ->get(route('crm.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.applications', ['new' => 2, 'active' => 3])
            ->where('stats.callbacks', 1));
});

it('hides counters of sections the user may not open', function () {
    $user = User::factory()->create()->givePermissionTo(Permission::ViewDashboard->value);

    $this->actingAs($user)->get(route('crm.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.applications', null)
            ->where('stats.callbacks', null));
});
