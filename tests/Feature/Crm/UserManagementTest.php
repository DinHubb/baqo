<?php

use App\Enums\Role as RoleEnum;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(RolePermissionSeeder::class));

function adminUser(): User
{
    return User::factory()->withRole(RoleEnum::Admin)->create();
}

it('forbids an operator from the users list', function () {
    $operator = User::factory()->withRole(RoleEnum::Operator)->create();

    $this->actingAs($operator)->get(route('crm.users.index'))->assertForbidden();
});

it('lets an admin open the users list', function () {
    $this->actingAs(adminUser())->get(route('crm.users.index'))->assertOk();
});

it('shows the create form with the available roles', function () {
    $this->actingAs(adminUser())->get(route('crm.users.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('crm/users/Create')
            ->where('roles', ['admin', 'moderator', 'operator']));
});

it('gives the users list the data the edit dialog needs', function () {
    $user = User::factory()->withRole(RoleEnum::Operator)->create();

    $this->actingAs(adminUser())->get(route('crm.users.index', ['search' => $user->email]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('crm/users/Index')
            ->where('users.data.0.id', $user->id)
            ->where('users.data.0.role', 'operator')
            ->where('roles', ['admin', 'moderator', 'operator']));
});

it('creates a user with a role', function () {
    $this->actingAs(adminUser())->post(route('crm.users.store'), [
        'name' => 'New',
        'email' => 'new@baqo.test',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => RoleEnum::Operator->value,
    ])->assertRedirect(route('crm.users.index'));

    $created = User::where('email', 'new@baqo.test')->firstOrFail();
    expect($created->hasRole('operator'))->toBeTrue();
});

it('rejects an invalid role', function () {
    $this->actingAs(adminUser())->post(route('crm.users.store'), [
        'name' => 'X',
        'email' => 'x@baqo.test',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'superuser',
    ])->assertSessionHasErrors('role');
});

it('changes a user role on update', function () {
    $user = User::factory()->withRole(RoleEnum::Operator)->create();

    $this->actingAs(adminUser())->patch(route('crm.users.update', $user), [
        'name' => $user->name,
        'email' => $user->email,
        'role' => RoleEnum::Moderator->value,
    ])->assertRedirect(route('crm.users.index'));

    expect($user->fresh()->hasRole('moderator'))->toBeTrue();
});

it('returns to the filtered list after an update', function () {
    $user = User::factory()->withRole(RoleEnum::Operator)->create();
    $filteredList = route('crm.users.index', ['search' => 'example', 'page' => 2]);

    $this->actingAs(adminUser())->from($filteredList)->patch(route('crm.users.update', $user), [
        'name' => $user->name,
        'email' => $user->email,
        'role' => RoleEnum::Operator->value,
    ])->assertRedirect($filteredList);
});

it('forbids deleting your own account', function () {
    $admin = adminUser();

    $this->actingAs($admin)->delete(route('crm.users.destroy', $admin))->assertForbidden();
});

it('forbids changing your own role', function () {
    $admin = adminUser();

    $this->actingAs($admin)->patch(route('crm.users.update', $admin), [
        'name' => $admin->name,
        'email' => $admin->email,
        'role' => RoleEnum::Operator->value,
    ])->assertForbidden();
});

it('has no user show route and does not 500 on a show request', function () {
    $user = User::factory()->withRole(RoleEnum::Operator)->create();

    // The resource omits `show`; GET on the member URI is a graceful 405, never a 500.
    $this->actingAs(adminUser())->get('/crm/users/'.$user->id)->assertMethodNotAllowed();
});

it('eager loads roles for the users list without an N+1', function () {
    User::factory()->count(5)->withRole(RoleEnum::Operator)->create();
    $admin = adminUser();

    DB::enableQueryLog();
    $this->actingAs($admin)->get(route('crm.users.index'))->assertOk();
    $roleQueries = collect(DB::getQueryLog())
        ->filter(fn (array $query): bool => str_contains($query['query'], 'model_has_roles'))
        ->count();
    DB::disableQueryLog();

    expect($roleQueries)->toBeLessThanOrEqual(2);
});

it('deletes another user', function () {
    $user = User::factory()->withRole(RoleEnum::Operator)->create();

    $this->actingAs(adminUser())->delete(route('crm.users.destroy', $user))->assertRedirect(route('crm.users.index'));

    expect(User::find($user->id))->toBeNull();
});
