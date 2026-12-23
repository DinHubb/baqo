<?php

use App\Enums\Role as RoleEnum;
use App\Models\User;
use App\Services\UserService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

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
    expect($created->email_verified_at)->not->toBeNull();
    expect(Hash::check('password', $created->password))->toBeTrue();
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

it('does not keep a new user when the role cannot be assigned', function () {
    $data = ['name' => 'New', 'email' => 'new@baqo.test', 'password' => 'password', 'role' => 'missing'];

    expect(fn () => app(UserService::class)->create($data))->toThrow(RoleDoesNotExist::class);

    $this->assertDatabaseMissing('users', ['email' => 'new@baqo.test']);
});

it('finds users by name or email', function (string $search) {
    $match = User::factory()->withRole(RoleEnum::Operator)->create(['name' => 'Rustam', 'email' => 'dispatch@baqo.test']);
    User::factory()->create(['name' => 'Other', 'email' => 'other@example.com']);

    $this->actingAs(adminUser())->get(route('crm.users.index', ['search' => $search]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.id', $match->id)
            ->where('filters.search', $search));
})->with(['name' => 'Rust', 'email' => 'dispatch@']);

it('keeps the search in the pagination links', function () {
    User::factory()->count(16)->create(['name' => 'Rustam']);

    $this->actingAs(adminUser())->get(route('crm.users.index', ['search' => 'Rustam']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 15)
            ->where('users.meta.links.2.url', fn (string $url) => str_contains($url, 'search=Rustam')));
});

it('rejects a search that is not a string', function () {
    $this->actingAs(adminUser())->from(route('crm.users.index'))->get('/crm/users?search[]=x')
        ->assertRedirect(route('crm.users.index'))
        ->assertSessionHasErrors('search');
});

it('applies the project password policy to users managed in the crm', function () {
    Password::defaults(fn () => Password::min(12));
    $user = User::factory()->withRole(RoleEnum::Operator)->create();
    $data = [
        'name' => 'New',
        'email' => 'new@baqo.test',
        'password' => 'short-pass',
        'password_confirmation' => 'short-pass',
        'role' => RoleEnum::Operator->value,
    ];
    $this->actingAs(adminUser());

    $this->post(route('crm.users.store'), $data)->assertSessionHasErrors('password');
    $this->patch(route('crm.users.update', $user), $data)->assertSessionHasErrors('password');

    $this->assertDatabaseMissing('users', ['email' => 'new@baqo.test']);
});

it('rejects an email that belongs to another user', function () {
    $user = User::factory()->withRole(RoleEnum::Operator)->create();
    $other = User::factory()->create();

    $this->actingAs(adminUser())->patch(route('crm.users.update', $user), [
        'name' => $user->name,
        'email' => $other->email,
        'role' => RoleEnum::Operator->value,
    ])->assertSessionHasErrors('email');
});

it('changes the password on update only when one is given', function (?string $password, string $expected) {
    $user = User::factory()->withRole(RoleEnum::Operator)->create();

    $this->actingAs(adminUser())->patch(route('crm.users.update', $user), [
        'name' => $user->name,
        'email' => $user->email,
        'password' => $password,
        'password_confirmation' => $password,
        'role' => RoleEnum::Operator->value,
    ])->assertSessionHasNoErrors();

    expect(Hash::check($expected, $user->fresh()->password))->toBeTrue();
})->with([
    'blank keeps the old one' => [null, 'password'],
    'new one replaces it' => ['new-password', 'new-password'],
]);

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

it('returns to the filtered list after a delete', function () {
    $user = User::factory()->withRole(RoleEnum::Operator)->create();
    $filteredList = route('crm.users.index', ['search' => 'example', 'page' => 2]);

    $this->actingAs(adminUser())->from($filteredList)->delete(route('crm.users.destroy', $user))
        ->assertRedirect($filteredList);

    $this->assertModelMissing($user);
});

it('steps back to the last page when the requested one is empty', function () {
    User::factory()->count(16)->create(['name' => 'Rustam']);

    $this->actingAs(adminUser())->get(route('crm.users.index', ['search' => 'Rustam', 'page' => 3]))
        ->assertRedirect(route('crm.users.index', ['search' => 'Rustam', 'page' => 2]));
});

it('shows an empty list instead of redirecting when nothing matches', function () {
    $this->actingAs(adminUser())->get(route('crm.users.index', ['search' => 'nobody']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 0));
});
