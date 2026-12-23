<?php

use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Enums\Role as RoleEnum;
use App\Exceptions\InvalidStatusChange;
use App\Models\Activity;
use App\Models\Application;
use App\Models\Extra;
use App\Models\Package;
use App\Models\User;
use App\Services\ApplicationService;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->service = app(ApplicationService::class);
    $this->package = Package::factory()->create(['price' => 3900, 'name' => ['ru' => 'Асос', 'tg' => 'Асос']]);
    $this->bus = Extra::factory()->create(['price' => 700]);
    $this->stream = Extra::factory()->create(['price' => 900]);
});

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function applicationData(Package $package, array $changes = []): array
{
    return [
        'gender' => 'male',
        'age_group' => 'adult',
        'pickup_location' => 'home',
        'address' => 'ул. Айни 45',
        'package_id' => $package->id,
        'contact_name' => 'Фаридун',
        'contact_phone' => '+992900000000',
        ...$changes,
    ];
}

test('a new application gets its total, number, link and first stage', function () {
    $application = $this->service->create(applicationData($this->package), [$this->bus->id, $this->stream->id], ApplicationSource::Site);

    $fresh = $application->fresh();
    expect($fresh->status)->toBe(ApplicationStatus::New);
    expect($fresh->total)->toBe(5500);
    expect($fresh->number)->toBe('A-'.(1000 + $application->id));
    expect($fresh->public_id)->toHaveLength(16);
    expect($fresh->statusChanges()->sole()->status)->toBe(ApplicationStatus::New);
});

test('extras already included in the package are not charged', function () {
    $this->package->includedExtras()->attach($this->bus);

    $application = $this->service->create(applicationData($this->package), [$this->bus->id, $this->stream->id], ApplicationSource::Site);

    expect($application->total)->toBe(4800);
    expect($application->extras()->pluck('extras.id')->all())->toBe([$this->stream->id]);
});

test('agreed prices survive a catalogue change, new choices use current prices', function () {
    $application = $this->service->create(applicationData($this->package), [$this->bus->id], ApplicationSource::Site);
    $this->package->update(['price' => 5000]);
    $this->bus->update(['price' => 1000]);

    $this->service->update($application->fresh(), ['address' => 'Новый адрес'], [$this->bus->id]);
    expect($application->fresh()->total)->toBe(4600);

    $this->service->update($application->fresh(), [], [$this->bus->id, $this->stream->id]);
    expect($application->fresh()->total)->toBe(5500);
});

test('changing the package applies its current price', function () {
    $application = $this->service->create(applicationData($this->package), [], ApplicationSource::Site);
    $other = Package::factory()->create(['price' => 6900]);

    $this->service->update($application->fresh(), ['package_id' => $other->id], []);

    expect($application->fresh()->total)->toBe(6900);
});

test('stages go one by one and remember who moved them', function () {
    $operator = User::factory()->create();
    $application = Application::factory()->create();

    $this->service->changeStatus($application, ApplicationStatus::Accepted, $operator);

    expect($application->fresh()->status)->toBe(ApplicationStatus::Accepted);
    $change = $application->statusChanges()->sole();
    expect($change->status)->toBe(ApplicationStatus::Accepted);
    expect($change->user_id)->toBe($operator->id);
    expect($change->created_at)->not->toBeNull();
});

test('a repeated click on a stale page does not move the application twice', function () {
    $operator = User::factory()->create();
    $application = Application::factory()->create();
    $this->service->changeStatus($application, ApplicationStatus::Accepted, $operator);

    expect(fn () => $this->service->changeStatus($application, ApplicationStatus::Accepted, $operator))
        ->toThrow(InvalidStatusChange::class);

    expect($application->fresh()->status)->toBe(ApplicationStatus::Accepted);
    expect($application->statusChanges()->count())->toBe(1);
});

test('forbidden status changes are rejected', function (ApplicationStatus $from, ApplicationStatus $to) {
    $application = Application::factory()->status($from)->create();

    expect(fn () => $this->service->changeStatus($application, $to, User::factory()->create()))
        ->toThrow(InvalidStatusChange::class);

    expect($application->fresh()->status)->toBe($from);
})->with([
    'skipping a stage' => [ApplicationStatus::New, ApplicationStatus::Farewell],
    'going back' => [ApplicationStatus::AtMosque, ApplicationStatus::Farewell],
    'cancelling a completed one' => [ApplicationStatus::Completed, ApplicationStatus::Cancelled],
    'reviving a cancelled one' => [ApplicationStatus::Cancelled, ApplicationStatus::Accepted],
]);

test('a mistaken move is rolled back by one stage and leaves the timeline', function () {
    $moderator = User::factory()->create();
    $application = Application::factory()->create();
    $this->service->changeStatus($application, ApplicationStatus::Accepted, $moderator);
    $this->service->changeStatus($application, ApplicationStatus::GravePreparation, $moderator);

    $this->service->revertStatus($application, ApplicationStatus::Accepted, $moderator);

    expect($application->fresh()->status)->toBe(ApplicationStatus::Accepted);
    expect($application->statusChanges()->pluck('status')->all())->toBe([ApplicationStatus::Accepted]);
    expect(Activity::query()->where('event', 'status_changed')->count())->toBe(3);
});

test('forbidden rollbacks are rejected', function (ApplicationStatus $from, ApplicationStatus $to) {
    $application = Application::factory()->status($from)->create();

    expect(fn () => $this->service->revertStatus($application, $to, User::factory()->create()))
        ->toThrow(InvalidStatusChange::class);

    expect($application->fresh()->status)->toBe($from);
})->with([
    'two stages at once' => [ApplicationStatus::AtMosque, ApplicationStatus::WashersOnSite],
    'a cancelled application' => [ApplicationStatus::Cancelled, ApplicationStatus::New],
]);

test('cancelling keeps the reason', function () {
    $application = Application::factory()->status(ApplicationStatus::Farewell)->create();

    $this->service->changeStatus($application, ApplicationStatus::Cancelled, User::factory()->create(), 'Семья отказалась');

    $this->assertDatabaseHas('applications', ['id' => $application->id, 'status' => 'cancelled', 'cancel_reason' => 'Семья отказалась']);
});

test('the audit log shows readable application changes', function () {
    $this->actingAs($operator = User::factory()->create(['name' => 'Оператор']));
    $application = $this->service->create(applicationData($this->package), [], ApplicationSource::Phone, $operator);
    $other = Package::factory()->create(['price' => 6900, 'name' => ['ru' => 'Комил', 'tg' => 'Комил']]);
    Activity::query()->delete();

    $this->service->update($application->fresh(), ['package_id' => $other->id], []);
    $this->service->changeStatus($application, ApplicationStatus::Accepted, $operator);

    [$updated, $moved] = Activity::query()->orderBy('id')->get()->all();
    expect($updated->attribute_changes->all())->toEqual([
        'attributes' => ['package_name' => 'Комил', 'total' => 6900],
        'old' => ['package_name' => 'Асос', 'total' => 3900],
    ]);
    expect($moved->event)->toBe('status_changed');
    expect($moved->attribute_changes->all())->toEqual(['old' => ['status' => 'new'], 'attributes' => ['status' => 'accepted']]);
    expect($moved->getProperty('subject_name'))->toBe("Заявка {$application->number}");
    expect($moved->getProperty('causer_name'))->toBe('Оператор');
});

test('roles can do only what they are allowed to with applications', function (RoleEnum $role, bool $manage, bool $cancel) {
    $this->seed(RolePermissionSeeder::class);
    $user = User::factory()->withRole($role)->create();
    $application = Application::factory()->create();

    expect($user->can('view', $application))->toBeTrue();
    expect($user->can('create', Application::class))->toBe($manage);
    expect($user->can('update', $application))->toBe($manage);
    expect($user->can('cancel', $application))->toBe($cancel);
    expect($user->can('revert', Application::factory()->status(ApplicationStatus::Completed)->create()))->toBe($cancel);
    expect($user->can('revert', $application))->toBeFalse();
})->with([
    'admin' => [RoleEnum::Admin, true, true],
    'moderator' => [RoleEnum::Moderator, true, true],
    'operator' => [RoleEnum::Operator, true, false],
]);

test('nobody can change a finished application', function (ApplicationStatus $status) {
    $this->seed(RolePermissionSeeder::class);
    $admin = User::factory()->withRole(RoleEnum::Admin)->create();
    $application = Application::factory()->status($status)->create();

    expect($admin->can('view', $application))->toBeTrue();
    expect($admin->can('update', $application))->toBeFalse();
    expect($admin->can('cancel', $application))->toBeFalse();
})->with([ApplicationStatus::Completed, ApplicationStatus::Cancelled]);

test('a user without a role cannot see applications', function () {
    $this->seed(RolePermissionSeeder::class);

    expect(User::factory()->create()->can('viewAny', Application::class))->toBeFalse();
});
