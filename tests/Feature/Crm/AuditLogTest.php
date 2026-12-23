<?php

use App\Enums\AuditEvent;
use App\Enums\Role as RoleEnum;
use App\Models\Activity;
use App\Models\User;
use App\Services\UserService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->withRole(RoleEnum::Admin)->create(['name' => 'Boss']);
    $this->user = User::factory()->withRole(RoleEnum::Operator)->create(['name' => 'Rustam', 'email' => 'rustam@baqo.test']);

    Activity::query()->delete();
    $this->actingAs($this->admin);
});

/**
 * @param  array<string, mixed>  $changes
 */
function updatePayload(array $changes = []): array
{
    return ['name' => 'Rustam', 'email' => 'rustam@baqo.test', 'role' => 'operator', ...$changes];
}

it('forbids a moderator from the audit log', function () {
    $moderator = User::factory()->withRole(RoleEnum::Moderator)->create();

    $this->actingAs($moderator)->get(route('crm.audit.index'))->assertForbidden();
});

it('records who created a user and with which role', function () {
    $this->post(route('crm.users.store'), updatePayload([
        'email' => 'new@baqo.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]))->assertSessionHasNoErrors();

    $entries = Activity::query()->orderBy('id')->get();
    expect($entries->pluck('event')->all())->toBe(['created', 'role_changed']);
    expect($entries->pluck('causer_id')->unique()->all())->toBe([$this->admin->id]);
    expect($entries[0]->attribute_changes->all())->toBe(['attributes' => ['name' => 'Rustam', 'email' => 'new@baqo.test']]);
});

it('records only the profile fields that changed', function () {
    $this->patch(route('crm.users.update', $this->user), updatePayload(['name' => 'Rustam N.']))->assertSessionHasNoErrors();

    $entry = Activity::query()->sole();
    expect($entry->event)->toBe('updated');
    expect($entry->attribute_changes->all())->toEqual([
        'attributes' => ['name' => 'Rustam N.'],
        'old' => ['name' => 'Rustam'],
    ]);
});

it('records a role change with the old and new role', function () {
    $this->patch(route('crm.users.update', $this->user), updatePayload(['role' => 'moderator']))->assertSessionHasNoErrors();

    $entry = Activity::query()->sole();
    expect($entry->event)->toBe('role_changed');
    expect($entry->attribute_changes->all())->toEqual([
        'old' => ['role' => 'operator'],
        'attributes' => ['role' => 'moderator'],
    ]);
});

it('records nothing when an update changes nothing', function () {
    $this->patch(route('crm.users.update', $this->user), updatePayload())->assertSessionHasNoErrors();

    $this->assertDatabaseEmpty('activity_log');
});

it('records a password change without the password', function () {
    app(UserService::class)->changePassword($this->user, 'brand-new-secret');

    $entry = Activity::query()->sole();
    expect($entry->event)->toBe('password_changed');
    expect($entry->toJson())
        ->not->toContain('brand-new-secret')
        ->not->toContain(json_encode($this->user->fresh()->password));
});

it('records a password change made in the settings', function () {
    $this->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasNoErrors();

    expect(Activity::query()->sole()->event)->toBe('password_changed');
});

it('keeps the names readable after the user is deleted', function () {
    $this->delete(route('crm.users.destroy', $this->user));

    $this->get(route('crm.audit.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('crm/audit/Index')
            ->has('activities.data', 1)
            ->where('activities.data.0.event', 'deleted')
            ->where('activities.data.0.causer', 'Boss')
            ->where('activities.data.0.subject', 'Rustam')
            ->where('activities.data.0.changes.0', ['field' => 'name', 'old' => 'Rustam', 'new' => null]));
});

it('names the user as the author when they delete their own account', function () {
    $this->actingAs($this->user)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

    $entry = Activity::query()->sole();
    expect($entry->event)->toBe('deleted');
    expect($entry->causer_id)->toBe($this->user->id);
    expect($entry->getProperty('causer_name'))->toBe('Rustam');
});

it('filters entries by event and author', function () {
    $service = app(UserService::class);
    $service->changePassword($this->user, 'new-password');
    $service->update($this->user, updatePayload(['name' => 'Renamed']));
    $this->actingAs($this->user);
    $service->changePassword($this->user, 'other-password');

    $this->actingAs($this->admin)
        ->get(route('crm.audit.index', ['event' => AuditEvent::PasswordChanged->value, 'causer' => $this->admin->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('activities.data', 1)
            ->where('activities.data.0.event', 'password_changed')
            ->where('activities.data.0.causer', 'Boss'));
});

it('rejects an unknown event filter', function () {
    $this->get(route('crm.audit.index', ['event' => 'nope']))->assertSessionHasErrors('event');
});
